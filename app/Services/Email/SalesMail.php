<?php

namespace App\Services\Email;

use App\Mail\SalesLetter;
use App\Models\Call;
use App\Models\Contact;
use App\Models\Email;
use App\Models\Lead;
use App\Models\User;
use App\Services\Audit;
use App\Services\ContactLog;
use App\Services\DoNotContact;
use App\Support\Ui\Ui;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** ร่าง ส่ง และบันทึกอีเมลถึงลูกค้า ทุกทางผ่านด่านห้ามติดต่อก่อนออกจากระบบ */
class SalesMail
{
    public function __construct(private DoNotContact $dnc, private ContactLog $log, private Audit $audit) {}

    /** ร่างจากสายที่บันทึกไว้ ข้อความมาจากสิ่งที่จดจริงเท่านั้น */
    public function fromCall(Call $c): Email
    {
        $c->loadMissing('products.vendor', 'facts', 'contact', 'lead');
        $names = $c->products->pluck('name')->unique()->implode(' และ ');
        $needs = $c->facts->filter(fn ($f) => $f->isLive())->pluck('text');
        $p = ['เรียน '.($c->contact_name ?? 'ผู้เกี่ยวข้อง'), 'ขอบคุณสำหรับเวลาคุยทางโทรศัพท์เมื่อวันที่ '.Ui::date($c->called_at, 'full').($names ? ' เรื่อง'.$names : '')];
        if ($needs->isNotEmpty()) {
            $p[] = "สรุปสิ่งที่คุยกัน\n".$needs->map(fn ($t) => '- '.$t)->implode("\n");
        }
        if ($c->promise) {
            $p[] = "สิ่งที่เราจะดำเนินการ\n".collect(preg_split('/\R/u', trim($c->promise)))->filter()->map(fn ($t) => '- '.ltrim($t, '- '))->implode("\n");
        }
        if ($c->next_step || $c->follow_on) {
            $p[] = 'ขั้นตอนถัดไป: '.trim(($c->next_step ?? 'ติดตามผล').($c->follow_on ? ($c->follow_kind === 'agreed' ? ' วันที่ ' : ' ภายในวันที่ ').Ui::date($c->follow_on, 'full') : ''));
        }
        $p[] = 'หากมีส่วนใดไม่ตรงกับที่คุยกัน ตอบกลับอีเมลฉบับนี้ได้เลย';
        $p[] = "ขอแสดงความนับถือ\n".auth()->user()->name;

        return Email::create($this->to($c->contact) + ['workspace_id' => $c->workspace_id, 'lead_id' => $c->lead_id, 'call_id' => $c->id, 'subject' => mb_substr('สรุปที่คุยกัน'.($names ? ' เรื่อง'.$names : 'ทางโทรศัพท์'), 0, 200), 'body' => implode("\n\n", $p),
            'next_step' => $c->next_step, 'follow_on' => $c->follow_on, 'follow_kind' => $c->follow_kind, 'created_by' => auth()->id()]);
    }

    /** @return array{contact_id: ?int, to_name: ?string, to_email: ?string} */
    public function to(?Contact $c): array
    {
        return $c && $c->email && ! $c->is_blocked ? ['contact_id' => $c->id, 'to_name' => $c->name, 'to_email' => $c->email] : ['contact_id' => null, 'to_name' => null, 'to_email' => null];
    }

    /** สิ่งที่ยังขาดก่อนส่ง ว่าง = ส่งได้ @return array<int, string> */
    public function missing(Email $e): array
    {
        $c = $e->contact;

        return array_values(array_filter([
            ! $c || ! $c->email ? 'เลือกผู้รับที่มีอีเมล' : null,
            $c && $c->got_from === 'other' && ! $c->informed_on && ! $c->knownOrigin() ? 'ใส่ว่าได้ข้อมูลของ '.$c->name.' มาจากไหน ที่หน้าลีด เมนูแก้ไขผู้ติดต่อ เพราะฉบับแรกต้องบอกเจ้าตัว' : null,
            $c?->mail_ok === 'no' ? 'ผู้รับไม่อนุญาตให้ส่งอีเมล' : null,
            trim((string) $e->subject) === '' ? 'ใส่หัวเรื่อง' : null,
            trim((string) $e->body) === '' ? 'ใส่เนื้อหา' : null,
        ]));
    }

    /** @return ?string null = ส่งแล้ว ไม่งั้นเป็นเหตุผล */
    public function send(Email $e, User $by): ?string
    {
        $this->check($e);
        if (! Postman::on()) {
            return 'เจ้าของระบบยังไม่ได้ตั้งอีเมลของระบบ คัดลอกไปส่งเองแล้วกดบันทึกว่าส่งแล้วได้';
        }
        // จองก่อนส่ง กดสองครั้งหรือสองแท็บจะมีคนเดียวที่ได้ส่ง
        $n = Email::whereKey($e->id)->whereNull('voided_at')->where(fn ($q) => $q->where('status', 'draft')->orWhere(fn ($x) => $x->where('status', 'sending')->where('sending_at', '<', now()->subMinutes(Email::STUCK_MINUTES))))
            ->update(['status' => 'sending', 'sending_at' => now(), 'error' => null, 'to_email' => $e->contact->email, 'to_name' => $e->contact->name]);
        if (! $n) {
            return 'ฉบับนี้ส่งไปแล้ว หรือกำลังส่งอยู่';
        }
        $e->refresh()->load('items', 'contact', 'lead');
        $error = Postman::send($e->to_email, new SalesLetter($e, $by, $this->foot($e)));
        if ($error) {
            $e->update(['status' => 'draft', 'sending_at' => null, 'error' => $error]);

            return $error;
        }
        $this->finish($e, $by, 'system', now());

        return null;
    }

    /** ส่งจากโปรแกรมอื่นแล้วกลับมาบันทึก */
    public function sentBySelf(Email $e, User $by, Carbon $at): void
    {
        $this->check($e);
        $n = Email::whereKey($e->id)->whereNull('voided_at')->where('status', '<>', 'sent')->update(['status' => 'sending', 'sending_at' => now(), 'to_email' => $e->contact->email, 'to_name' => $e->contact->name]);
        if ($n) {
            $this->finish($e->refresh(), $by, 'self', $at);
        }
    }

    private function finish(Email $e, User $by, string $via, Carbon $at): void
    {
        DB::transaction(function () use ($e, $by, $via, $at) {
            $e->update(['status' => 'sent', 'sent_via' => $via, 'sent_at' => $at, 'sent_by' => $by->id, 'sending_at' => null, 'error' => null]);
            // ฉบับที่ออกจากระบบมีประกาศแจ้งที่มาของข้อมูลอยู่ท้ายฉบับ จึงนับว่าแจ้งเจ้าของข้อมูลแล้ว
            if ($e->contact && ! $e->contact->informed_on && $e->contact->got_from === 'other') {
                $e->contact->update(['informed_on' => $at->toDateString(), 'informed_via' => 'email']);
            }
            $this->log->follow($e->lead, $e);
            $this->log->sync($e->lead);
            $this->audit->log('email.sent', ($via === 'system' ? 'ส่งอีเมลถึง ' : 'บันทึกว่าส่งอีเมลถึง ').$e->to_name.' เรื่อง '.$e->subject, [], $e->workspace_id, 'lead:'.$e->lead_id);
        });
    }

    private function check(Email $e): void
    {
        $e->loadMissing('contact', 'lead');
        $this->dnc->guard($e->lead, $e->contact);
        // เผื่อเพิ่งมีคนตั้งห้ามเบอร์หรืออีเมลเดียวกันจากลีดอื่น ตรวจจากรายชื่อจริงอีกครั้ง
        if ($e->contact && $this->dnc->hits([$e->contact->phone], [$e->contact->email], null, $e->workspace_id)) {
            $this->dnc->stop($e->contact->name.' อยู่ในรายชื่อห้ามติดต่อ', $e->lead);
        }
    }

    public static function stopLink(Email $e): string
    {
        return route('stop.show', $e->token);
    }

    /** ท้ายอีเมล: ใครส่ง ได้ข้อมูลจากไหน และหยุดรับอย่างไร */
    public function foot(Email $e): string
    {
        $org = setting('org.name', config('dealone.name'));
        $p = [implode(' · ', array_filter([$org, setting('org.address') ? preg_replace('/\s+/u', ' ', setting('org.address')) : null, setting('org.phone')]))];
        $c = $e->contact;
        if ($c && $c->got_from === 'other' && ! $c->informed_on) {
            $p[] = 'เราได้ชื่อและอีเมลของคุณจาก'.($c->knownOrigin() ? ' '.$c->knownOrigin() : ' (ยังไม่ได้ใส่ที่มา)').' และเก็บไว้เพื่อติดต่อเรื่องงานเท่านั้น'.(($way = setting('privacy.contact') ?: setting('org.email')) ? ' ขอดูหรือลบข้อมูลได้ที่ '.$way : '');
        }
        if (setting('privacy.url')) {
            $p[] = 'ประกาศความเป็นส่วนตัว '.setting('privacy.url');
        }

        return implode("\n", $p);
    }

    /** ทั้งฉบับแบบข้อความ สำหรับคัดลอกไปส่งเอง */
    public function plain(Email $e): string
    {
        $links = $e->items->where('kind', 'ready')->whereNotNull('url')->map(fn ($i) => $i->label.': '.$i->url)->implode("\n");

        return trim($e->body.($links ? "\n\nเอกสาร\n".$links : ''))."\n\n--\n".$this->foot($e)."\nไม่ต้องการให้ติดต่ออีก กดที่ ".self::stopLink($e);
    }

    /** ลบไฟล์ของร่างที่ทิ้ง */
    public function dropFiles(Email $e): void
    {
        Storage::disk('local')->delete($e->items->pluck('file_path')->filter()->all());
    }

    /** ลูกค้ากดลิงก์ในอีเมล */
    public function stop(Email $e): void
    {
        $e->loadMissing('contact', 'lead');
        if ($this->dnc->hits([], [$e->to_email], null, $e->workspace_id)) {
            return;
        }
        $c = $e->contact && $e->contact->email === mb_strtolower((string) $e->to_email) ? $e->contact : null;
        $note = 'กดลิงก์ในอีเมลเรื่อง '.$e->subject;
        $c ? $this->dnc->contact($e->lead, $c, 'ask', $note, 'เจ้าตัว') : $this->dnc->manual(($e->to_name ?? $e->to_email).' ('.$e->lead->company.')', null, $e->to_email, 'ask', $note, $e->workspace_id, 'เจ้าตัว');
    }
}
