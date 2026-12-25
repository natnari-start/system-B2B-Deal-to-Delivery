<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Contact;
use App\Models\Fact;
use App\Models\Lead;
use App\Models\Product;
use App\Models\User;
use App\Models\WebInquiry;
use App\Models\Workspace;
use App\Support\LeadKeys;
use App\Support\Notify\Notifier;
use App\Support\Permissions;
use App\Support\Storefront;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * ฟอร์มจากหน้าเว็บกลายเป็นลีด ทำงานโดยไม่มีผู้ใช้เข้าสู่ระบบ ทุกคำสั่งจึงระบุพื้นที่ทำงานเอง
 * คนกรอกคือใครก็ไม่รู้ ข้อมูลเดิมในระบบจึงไม่ถูกแก้ทับ เพิ่มได้อย่างเดียว
 */
class WebLeads
{
    public function __construct(private DoNotContact $dnc, private LeadService $leads, private CalendarService $calendar, private Audit $audit) {}

    /** @param array{company: string, name: string, phone: string, email: ?string, message: ?string, mail_ok: bool} $d */
    public function take(Workspace $ws, array $d, ?Product $p): ?WebInquiry
    {
        $key = hash('sha256', implode('|', [$ws->id, LeadKeys::phone($d['phone']), $p?->id, preg_replace('/\s+/u', '', (string) $d['message']), today()->toDateString()]));
        try {
            return DB::transaction(function () use ($ws, $d, $p, $key) {
                $q = WebInquiry::create(['workspace_id' => $ws->id, 'product_id' => $p?->id, 'dup_key' => $key, 'consent_at' => now(), 'consent_text' => Storefront::consent().($d['mail_ok'] ? "\n".Storefront::consent(Storefront::MAIL) : '')] + $d);
                // เช็กก่อนสร้างผู้ติดต่อ: เคยขอไม่ให้ติดต่อแล้วส่งมาเอง เก็บไว้ให้ผู้จัดการตัดสิน เบอร์ยังปิดเหมือนเดิม
                $blocked = (bool) $this->dnc->hits([$d['phone']], [$d['email']], null, $ws->id);
                [$l, $c, $new] = $this->place($ws, $d);
                $blocked = $blocked || $l->dnc_at !== null;
                $q->update(['lead_id' => $l->id, 'contact_id' => $c->id, 'new_lead' => $new, 'was_blocked' => $blocked]);
                if ($p) {
                    $l->products()->syncWithoutDetaching([$p->id]);
                }
                if ($text = trim(($p ? 'สนใจ '.$p->name : '').($d['message'] ? "\n".$d['message'] : ''))) {
                    Fact::create(['workspace_id' => $ws->id, 'lead_id' => $l->id, 'kind' => 'customer', 'text' => $text, 'said_by' => $d['name'], 'said_via' => 'web', 'happened_on' => today()]);
                }
                if ($blocked) {
                    $this->dnc->recompute($ws->id);
                } else {
                    if (in_array($l->status, ['paused', 'closed'], true)) {
                        $l->update(['status' => $l->touched_at ? 'talking' : 'new']); // กลับมาสนใจเอง
                    }
                    $this->callBack($l, $c, $p);
                }
                $this->leads->refresh($l);
                $this->audit->log('lead.web', ($new ? 'ลีดใหม่จากหน้าเว็บ ' : 'ส่งฟอร์มจากหน้าเว็บ ').$l->company.($p ? ' สนใจ '.$p->name : ''), [], $ws->id, 'lead:'.$l->id);
                Notifier::now('web', (string) $q->id, $ws->id, $blocked ? 'คนที่ขอไม่ให้ติดต่อส่งฟอร์มมาเอง' : 'มีคนสนใจจากหน้าเว็บ', $l->company.' '.$d['name'].($p ? ' สนใจ '.$p->name : ''), route('leads.go', $l, false), $l->owner_id);

                return $q;
            });
        } catch (UniqueConstraintViolationException) {
            return null; // กดส่งซ้ำในวันเดียวกัน ทีมได้เรื่องแรกแล้ว
        }
    }

    /** หาลีดเดิมจากเบอร์หรืออีเมลก่อน แล้วค่อยดูชื่อบริษัท ไม่เจอสร้างใหม่ @return array{0: Lead, 1: Contact, 2: bool} */
    private function place(Workspace $ws, array $d): array
    {
        $phone = LeadKeys::phone($d['phone']);
        $mail = $d['email'] ? mb_strtolower($d['email']) : null;
        $have = Contact::where('workspace_id', $ws->id)->whereHas('lead')->where(fn ($q) => $q->where('phone_key', $phone)->when($mail, fn ($x) => $x->orWhere('email', $mail)))
            ->orderByRaw('case when phone_key = ? then 0 else 1 end', [$phone])->latest('id')->first();
        if ($have) {
            // เบอร์และอีเมลตรงกันทั้งคู่จึงเชื่อว่าเป็นคนเดิม คำไม่อนุญาตเดิมยังชนะ
            if ($d['mail_ok'] && $mail && $have->email === $mail && $have->phone_key === $phone && $have->mail_ok !== 'no') {
                $have->update(['mail_ok' => 'yes', 'mail_ok_on' => today()]);
            }

            return [$have->lead, $have, false];
        }
        $key = LeadKeys::company($d['company']);
        $l = mb_strlen($key) >= 3 ? Lead::where('workspace_id', $ws->id)->where('company_key', $key)->orderByRaw("case when status = 'closed' then 1 else 0 end")->latest('id')->first() : null;
        $new = ! $l;
        $l ??= Lead::create(['workspace_id' => $ws->id, 'company' => $d['company'], 'source' => 'site', 'status' => 'new', 'owner_id' => $this->owner($ws)]);
        $c = $l->contacts()->create(['workspace_id' => $ws->id, 'name' => $d['name'], 'phone' => $d['phone'], 'email' => $mail, 'origin' => 'ฟอร์มหน้าเว็บ', 'is_main' => $new, 'got_from' => 'self', 'got_on' => today()] + ($d['mail_ok'] && $mail ? ['mail_ok' => 'yes', 'mail_ok_on' => today()] : []));

        return [$l, $c, $new];
    }

    /** คนที่ตั้งไว้ให้รับลีดจากเว็บ ออกจากทีมไปแล้วถือว่าไม่ได้ตั้ง */
    private function owner(Workspace $ws): ?int
    {
        $u = User::where('is_active', true)->find((int) setting('web.owner'));

        return $u && ($u->isOwner() || $u->workspaces()->whereKey($ws->id)->exists()) && $u->allowedTo(Permissions::EDIT, $ws->id) ? $u->id : null;
    }

    /** งานโทรกลับในวันทำการ มีค้างได้ชิ้นเดียวต่อลีด */
    private function callBack(Lead $l, Contact $c, ?Product $p): void
    {
        if ($c->is_blocked || Activity::open()->where('lead_id', $l->id)->where('origin', 'web')->exists()) {
            return;
        }
        $at = now()->hour >= 17 ? today()->addDay() : today();
        while (Carbon::parse($at)->isWeekend()) {
            $at = $at->copy()->addDay();
        }
        $this->calendar->create(['workspace_id' => $l->workspace_id, 'lead_id' => $l->id, 'contact_id' => $c->id, 'type' => 'call', 'title' => mb_substr('โทรกลับ '.($p ? 'สนใจ '.$p->name : 'ส่งข้อความจากหน้าเว็บ'), 0, 300), 'starts_at' => $at, 'assignee_id' => $l->owner_id, 'origin' => 'web']);
    }

    /** ไม่ใช่ลูกค้าจริง: ซ่อนคำขอ ยกเลิกงานโทรกลับ ลีดที่ฟอร์มนี้สร้างและยังไม่มีใครแตะย้ายลงถังขยะ */
    public function spam(WebInquiry $q): bool
    {
        return DB::transaction(function () use ($q) {
            $q->update(['is_spam' => true, 'done_at' => now(), 'done_by' => auth()->id()]);
            $l = $q->lead;
            $this->calendar->cancelWhere(fn ($x) => $x->where('lead_id', $l->id)->where('origin', 'web'), 'ฟอร์มสแปม');
            $gone = $q->new_lead && ! $l->trashed() && ! $l->touched_at && ! $l->deals()->exists() && ! $l->calls()->exists() && ! $l->emails()->exists() && ! WebInquiry::where('lead_id', $l->id)->where('is_spam', false)->exists();
            if ($gone) {
                $l->delete();
            }
            $this->audit->log('lead.web', 'แจ้งว่าฟอร์มของ '.$q->company.' เป็นสแปม'.($gone ? ' และลบลีด' : ''), [], $q->workspace_id, 'lead:'.$l->id);

            return $gone;
        });
    }

    /** สแปมเก็บไว้ 30 วันแล้วลบ พร้อมสถิติที่เก่าเกิน 2 ปี */
    public static function sweep(): void
    {
        foreach (WebInquiry::where('is_spam', true)->where('updated_at', '<', now()->subDays(30))->with('lead')->limit(500)->get() as $q) {
            $q->new_lead && $q->lead?->trashed() ? $q->lead->forceDelete() : $q->delete();
        }
        DB::table('product_stats')->where('day', '<', today()->subYears(2)->toDateString())->delete();
    }
}
