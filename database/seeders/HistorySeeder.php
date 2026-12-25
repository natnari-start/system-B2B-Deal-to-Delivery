<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\Call;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Email;
use App\Models\Industry;
use App\Models\Lead;
use App\Models\Notice;
use App\Models\Product;
use App\Models\User;
use App\Models\Workspace;
use App\Services\CalendarService;
use App\Services\ContactLog;
use App\Services\DealService;
use App\Services\Email\SalesMail;
use App\Services\LeadService;
use App\Services\WebLeads;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** งานย้อนหลัง 60 วันของทีมหลัก รายงานและหน้าหลักจึงมีตัวเลขให้ดู ทุกอย่างผ่านบริการจริงโดยย้อนเวลา */
class HistorySeeder extends Seeder
{
    /** บริษัท => [อุตสาหกรรม, ผู้ดูแล, แหล่ง, สินค้า, ผู้ติดต่อ, ตำแหน่ง, ชื่อดีล, บาท, จบแบบไหน, วันที่เริ่ม, วันที่จบ, ปัญหา, คนเกี่ยวข้อง] */
    public const LEADS = [
        'บริษัท สมมติค้าปลีก จำกัด' => ['ค้าปลีก', 'sales', 'refer', 'ระบบแจ้งซ่อม', 'คุณกมล สมมติ', 'ผู้จัดการอาคาร', 'ระบบแจ้งซ่อม 20 สาขา', 288000, 'delivered', 58, 34, 'แจ้งซ่อมทางไลน์แล้วงานหล่น', 'ผู้จัดการอาคารอนุมัติเองได้'],
        'บริษัท ตัวอย่างคลังเย็น จำกัด' => ['ขนส่งและคลังสินค้า', 'nida', 'web', 'บริการดูแลเครือข่าย', 'คุณวิภา ตัวอย่าง', 'หัวหน้าไอที', 'ดูแลเครือข่าย 3 คลัง', 420000, 'delivered', 45, 9, 'อินเทอร์เน็ตคลังหลุดสัปดาห์ละครั้ง', 'ฝ่ายไอทีเสนอ กรรมการลงนาม'],
        'บริษัท สมมติการพิมพ์ จำกัด' => ['โรงงาน', 'sales', 'event', 'ระบบเอกสารดิจิทัล', 'คุณธนา สมมติ', 'เจ้าของกิจการ', 'เอกสารดิจิทัลโรงพิมพ์', 90000, 'price', 40, 12, 'หาใบสั่งงานเก่าไม่เจอ', 'เจ้าของตัดสินใจคนเดียว'],
        'โรงแรมตัวอย่างชายเขา' => ['โรงแรม', 'nida', 'social', 'ระบบแจ้งซ่อม', 'คุณอรุณี ตัวอย่าง', 'ผู้จัดการทั่วไป', 'ระบบแจ้งซ่อมห้องพัก', 60000, 'rival', 52, 30, 'แม่บ้านแจ้งซ่อมผ่านกระดาษ', 'ผู้จัดการทั่วไปเลือกระบบ'],
        'ตัวอย่างฟิตเนสคลับ' => ['บริการ', 'sales', 'old', 'ระบบจองคิว', 'คุณเอกชัย สมมติ', 'ผู้จัดการสาขา', 'จองคลาสออนไลน์', 48000, 'quiet', 36, 22, 'ลูกค้าโทรมาจองคลาสวันละหลายสิบสาย', 'ผู้จัดการสาขาเสนอเจ้าของ'],
    ];

    /** บริษัทที่ส่งฟอร์มจากหน้าเว็บ */
    public const WEB = 'ร้านสมมติเบเกอรี่';

    /** สินค้าเด่นบนหน้าเว็บ => [ประโยคสั้น, จุดเด่น] */
    private const SHOP = [
        'ระบบจองคิว' => ['ลูกค้าจองเองจากมือถือ หน้าร้านไม่ต้องรับสายจองทั้งวัน', "จองได้ตลอดวันจากมือถือ\nเตือนก่อนถึงคิว ลดคนไม่มาตามนัด\nดูคิวทุกสาขาในหน้าเดียว"],
        'ระบบแจ้งซ่อม' => ['แจ้งซ่อมพร้อมรูป งานไม่หล่น รู้ว่าใครกำลังทำ', "ถ่ายรูปแจ้งจากมือถือ\nมอบงานช่างและตามสถานะได้\nดูประวัติซ่อมของแต่ละจุด"],
        'ระบบรับสายอัตโนมัติ' => ['สายเต็มก็ไม่เสียลูกค้า ระบบรับแทนแล้วแยกแผนก', "รับสายแทนตอนสายเต็ม\nแยกแผนกตามที่ลูกค้าเลือก\nมีรายงานสายที่พลาดทุกวัน"],
    ];

    public function run(): void
    {
        $ws = Workspace::where('code', 'MAIN')->value('id');
        if (! $ws || Lead::withTrashed()->where('company', self::WEB)->exists()) {
            return;
        }
        $log = (int) AuditLog::max('id');
        $bell = (int) Notice::max('id');
        $was = auth()->user();
        try {
            foreach (self::LEADS as $company => $r) {
                $this->story($ws, $company, $r);
            }
            $this->shop($ws);
        } finally {
            Carbon::setTestNow();
            $was ? auth()->setUser($was) : auth()->forgetUser();
        }
        // ข้อมูลตัวอย่างไม่ควรไปขึ้นเป็นแจ้งเตือนหรือประวัติการใช้งานจริง
        AuditLog::where('id', '>', $log)->delete();
        Notice::where('id', '>', $bell)->delete();
        DB::table('notify_marks')->where('mark', 'like', 'assigned:%')->orWhere('mark', 'like', 'web:%')->delete();
        DB::table('outbox_messages')->delete();
    }

    private function at(int $ago, int $h = 10, int $m = 0): void
    {
        // เวลาไม่เกินตอนนี้ ข้อมูลวันนี้จึงไม่อยู่ในอนาคต
        $t = Carbon::parse('now')->subDays($ago)->setTime($h, $m);
        Carbon::setTestNow($t->isFuture() ? null : $t);
    }

    private function back(): void
    {
        Carbon::setTestNow();
    }

    private function story(int $ws, string $company, array $r): void
    {
        [$ind, $owner, $source, $product, $person, $title, $deal, $baht, $end, $from, $to, $problem, $who] = $r;
        $u = User::where('email', $owner.'@example.com')->first();
        $p = Product::where('workspace_id', $ws)->where('name', $product)->orderBy('id')->first();
        if (! $u || ! $p) {
            return;
        }
        auth()->setUser($u);
        $s = app(DealService::class);
        $this->go($from, 9);
        $l = Lead::create(['workspace_id' => $ws, 'company' => $company, 'industry_id' => Industry::firstOrCreate(['workspace_id' => $ws, 'name' => $ind])->id, 'about' => 'ธุรกิจ'.$ind.' ข้อมูลสมมติสำหรับลองใช้ระบบ', 'source' => $source, 'status' => 'talking', 'owner_id' => $u->id,
            'opener' => 'โทรมาเรื่อง'.$product.' ที่ทีมงานสนใจ', 'questions' => "ตอนนี้ทำอย่างไรอยู่\nใครเป็นคนตัดสินใจเรื่องนี้"]);
        $l->products()->sync([$p->id]);
        $c = $l->contacts()->create(['workspace_id' => $ws, 'name' => $person, 'title' => $title, 'role' => 'decide', 'phone' => '081-000-7'.str_pad((string) $l->id, 3, '0', STR_PAD_LEFT), 'email' => 'history'.$l->id.'@example.com', 'origin' => 'ข้อมูลตัวอย่าง', 'is_main' => true, 'informed_on' => today(), 'informed_via' => 'call', 'mail_ok' => 'yes', 'mail_ok_on' => today()]);
        $this->ring($l, $c, 'noanswer', null, null);
        $this->go($from - 1, 14);
        $call = $this->ring($l, $c, 'talked', 'เล่าปัญหาที่เจอ และขอดูตัวอย่างจริง', $p->id, $end === 'quiet' ? 'some' : 'high');
        app(LeadService::class)->refresh($l);
        $d = $s->open(['workspace_id' => $ws, 'lead_id' => $l->id, 'name' => $deal, 'value' => $baht * 100], [$p->id]);
        $said = ['said_by' => $person, 'said_via' => 'call', 'happened_on' => today()->toDateString()];
        $s->check($d, 'problem', 'ok', $problem, null, $said);
        $s->check($d, 'decider', 'ok', $who, null, $said);
        $s->check($d, 'users', 'ok', 'หน้างานเป็นคนใช้ '.$title.'เป็นคนตรวจ', null, $said);
        $s->move($d, 2, ['call_id' => $call->id, 'agree' => 'ให้นัดดูของจริง']);

        $this->go($from - 5, 13);
        $a = app(CalendarService::class)->create(['workspace_id' => $ws, 'lead_id' => $l->id, 'deal_id' => $d->id, 'contact_id' => $c->id, 'type' => 'demo', 'title' => 'สาธิต'.$product, 'starts_at' => now(), 'has_time' => true, 'kind' => 'agreed', 'assignee_id' => $u->id]);
        app(CalendarService::class)->finish($a, now(), 'ดูครบทุกหน้า ขอข้อเสนอราคา');
        $s->move($d, 3, []);
        $this->mail($l, $c, $call, $u, 'สรุปจากที่ดูระบบ และข้อเสนอ', "ขอบคุณที่ให้เวลาดูระบบ\n\nแนบข้อเสนอตามที่คุยกัน");
        if ($end === 'quiet') {
            $this->go($to, 11);
            $this->ring($l, $c, 'talked', 'ขอปรึกษาเจ้าของก่อน', $p->id, 'some');
            Activity::where('lead_id', $l->id)->where('status', 'planned')->update(['status' => 'cancelled', 'cancel_note' => 'ลูกค้าขอเวลา']);
            app(CalendarService::class)->sync($l->id);
            $this->back();

            return;
        }
        $this->go((int) (($from + $to) / 2), 10);
        $s->check($d, 'budget', 'ok', 'ตั้งงบไว้ราว '.number_format($baht).' บาท', null, ['happened_on' => today()->toDateString()] + $said);
        $s->move($d, 4, ['offer_on' => today()->toDateString(), 'offer_docs' => 'ใบเสนอราคา ตัวอย่าง-'.$d->id]);
        $this->go($to, 15);
        if ($end !== 'delivered') {
            $this->ring($l, $c, 'talked', 'แจ้งผลการเลือก', null);
            $s->lose($d, $end, $end === 'price' ? 'งบเหลือครึ่งเดียวของที่เสนอ' : 'เลือกเจ้าเดิมที่ใช้อยู่แล้ว');
        } else {
            $this->ring($l, $c, 'talked', 'ตกลงตามข้อเสนอ ส่งใบสั่งซื้อแล้ว', $p->id, 'high');
            $s->move($d, 6, ['agree_by' => $person, 'agree_on' => today()->toDateString(), 'agree_via' => 'call', 'close_ref' => 'PO-ตัวอย่าง-'.$d->id, 'closed_on' => today()->toDateString()]);
            $half = intdiv($baht * 100, 2);
            foreach ([['งวดที่ 1 มัดจำ', 0, $half], ['งวดที่ 2 หลังส่งมอบ', 14, $baht * 100 - $half]] as $i => [$label, $in, $amt]) {
                $pay = $d->payments()->create(['label' => $label, 'amount' => $amt, 'due_on' => today()->addDays($in)->toDateString()]);
                if ($i === 0 || $to > 14) {
                    $s->receive($pay, ['request_id' => (string) Str::uuid(), 'amount' => $amt, 'paid_on' => today()->addDays($in)->toDateString(), 'method' => 'transfer', 'ref' => 'ตัวอย่าง-'.$pay->id]);
                }
            }
            $this->go(max(1, $to - 5), 16);
            $s->move($d, 7, ['delivered_on' => today()->toDateString(), 'received_by' => $person]);
        }
        Activity::where('lead_id', $l->id)->where('status', 'planned')->update(['status' => 'cancelled', 'cancel_note' => 'จบดีลแล้ว']);
        app(CalendarService::class)->sync($l->id);
        app(LeadService::class)->refresh($l->refresh());
        $this->back();
    }

    private function go(int $ago, int $h): void
    {
        $this->back();
        $this->at($ago, $h);
    }

    private function ring(Lead $l, Contact $c, string $result, ?string $note, ?int $product, string $interest = 'unasked'): Call
    {
        $call = Call::create(['workspace_id' => $l->workspace_id, 'lead_id' => $l->id, 'contact_id' => $c->id, 'contact_name' => $c->name, 'user_id' => $l->owner_id, 'request_id' => (string) Str::uuid(), 'called_at' => now(), 'result' => $result, 'note' => $note]);
        if ($product) {
            $call->products()->sync([$product => ['interest' => $interest]]);
        }
        app(ContactLog::class)->sync($l);

        return $call;
    }

    private function mail(Lead $l, Contact $c, Call $call, User $u, string $subject, string $body): void
    {
        $e = Email::create(['workspace_id' => $l->workspace_id, 'lead_id' => $l->id, 'contact_id' => $c->id, 'call_id' => $call->id, 'to_name' => $c->name, 'to_email' => $c->email, 'subject' => $subject, 'body' => 'เรียน '.$c->name."\n\n".$body, 'next_step' => 'โทรถามผล', 'created_by' => $u->id]);
        $e->items()->create(['kind' => 'ready', 'label' => 'ข้อเสนอฉบับย่อ', 'url' => 'https://example.com/offer']);
        app(SalesMail::class)->sentBySelf($e->load('contact', 'lead', 'items'), $u, now());
    }

    /** ข้อความบนหน้าเว็บ และคำขอที่รอติดต่อ 1 ราย หน้าเว็บยังปิดอยู่จนกว่าเจ้าของจะเปิดเอง */
    private function shop(int $ws): void
    {
        $this->back();
        $n = 0;
        foreach (self::SHOP as $name => [$teaser, $points]) {
            $p = Product::where('workspace_id', $ws)->where('name', $name)->orderBy('id')->first();
            $p?->forceFill(['web_teaser' => $teaser, 'web_points' => $points, 'web_pin' => true])->save();
            for ($i = 0; $p && $i < 14; $i++) {
                DB::table('product_stats')->insertOrIgnore(['product_id' => $p->id, 'day' => today()->subDays($i)->toDateString(), 'views' => 3 + ($i * 7 + $n * 5) % 11, 'asks' => $i === 3 + $n ? 1 : 0]);
            }
            $n++;
        }
        auth()->forgetUser();
        app(WebLeads::class)->take(Workspace::find($ws), ['company' => self::WEB, 'name' => 'คุณปวีณา สมมติ', 'phone' => '081-000-7999', 'email' => 'bakery@example.com', 'message' => 'มีหน้าร้าน 2 สาขา อยากให้ลูกค้าจองรับเค้กล่วงหน้า', 'mail_ok' => true],
            Product::where('workspace_id', $ws)->where('name', 'ระบบจองคิว')->orderBy('id')->first());
    }
}
