<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Call;
use App\Models\Email;
use App\Models\Fact;
use App\Models\Industry;
use App\Models\Lead;
use App\Models\Notice;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Source;
use App\Models\Tag;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Workspace;
use App\Services\CalendarService;
use App\Services\ContactLog;
use App\Services\DealService;
use App\Services\DoNotContact;
use App\Services\LeadService;
use App\Services\Playbook\Playbook;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** แคตตาล็อกและลีดตัวอย่าง บริษัท คน เบอร์ และอีเมลสมมติทั้งหมด เบอร์ 000-0000 โทรไม่ติด */
class SalesSeeder extends Seeder
{
    /** บริษัท => [รายละเอียด, [ชื่อ, หมวด, ราคา, ทำอะไรได้, เหมาะกับใคร]] ชื่อ "ระบบจองคิว" มี 2 บริษัทโดยตั้งใจ */
    public const VENDORS = [
        'สมมติคลาวด์' => ['ซอฟต์แวร์รายเดือนสำหรับธุรกิจบริการ', [
            ['ระบบจองคิว', 'ระบบหน้าร้าน', 'เริ่มต้นเดือนละ 990 บาทต่อสาขา', 'ลูกค้าจองผ่านมือถือ ระบบเตือนก่อนถึงคิว และหน้าร้านเห็นคิวของทุกสาขา', 'ร้านอาหาร คลินิก และศูนย์บริการที่ลูกค้ารอคิวนาน'],
            ['ระบบเอกสารดิจิทัล', 'งานสำนักงาน', 'เริ่มต้นเดือนละ 2,500 บาท', 'เก็บเอกสาร ส่งอนุมัติตามลำดับ และค้นย้อนหลังด้วยคำในเอกสาร', 'บริษัทที่ยังเดินแฟ้มขออนุมัติ หรือหาเอกสารเก่าไม่เจอ'],
            ['ระบบแจ้งซ่อม', 'งานสำนักงาน', 'เริ่มต้นเดือนละ 1,200 บาท', 'แจ้งซ่อมจากมือถือพร้อมรูป มอบงานช่าง และดูว่างานค้างที่ใคร', 'โรงแรม โรงงาน และอาคารที่รับแจ้งซ่อมทางแชต'],
        ]],
        'ตัวอย่างเทค' => ['ระบบสื่อสารและเครือข่ายสำหรับองค์กร', [
            ['ระบบรับสายอัตโนมัติ', 'ระบบโทรศัพท์', 'ประเมินตามจำนวนสาย', 'รับสายแทนตอนสายเต็ม แยกแผนก และส่งสรุปสายที่พลาดทุกวัน', 'ธุรกิจที่ลูกค้าโทรเข้าเยอะ แต่คนรับสายมีน้อย'],
            ['ระบบคอลเซ็นเตอร์', 'ระบบโทรศัพท์', 'เริ่มต้น 5 ที่นั่ง', 'กระจายสายให้ทีม อัดเสียง และดูเวลารอสายแบบทันที', 'ทีมบริการลูกค้าตั้งแต่ 5 คนขึ้นไป'],
            ['ระบบจองคิว', 'ระบบหน้าร้าน', 'ราคาตามจำนวนตู้', 'ตู้กดบัตรคิวหน้าสาขา พร้อมจอเรียกคิวและเสียงประกาศ', 'สถานที่ที่ลูกค้าเดินเข้ามาเองและไม่ถนัดใช้มือถือ'],
            ['บริการดูแลเครือข่าย', 'บริการ', 'สัญญารายปี', 'ดูแลอินเทอร์เน็ตและอุปกรณ์ทุกสาขา แจ้งก่อนที่สาขาจะรู้ว่าระบบล่ม', 'ธุรกิจหลายสาขาที่ไม่มีฝ่ายไอทีประจำ'],
        ]],
    ];

    /** [บริษัท, อุตสาหกรรม, ผู้ดูแล, สถานะ, สินค้า, แท็ก, แหล่ง, ผู้ติดต่อ [ชื่อ, ตำแหน่ง, บทบาท], โน้ต, เปิดสาย, คำถาม] */
    public const LEADS = [
        ['บริษัท สมมติฟู้ดส์ จำกัด', 'อาหารและเครื่องดื่ม', 'sales', 'new', ['สมมติคลาวด์|ระบบจองคิว'], ['กรุงเทพ', 'หลายสาขา'], 'web', ['คุณวิภา สมมติ', 'ผู้จัดการฝ่ายปฏิบัติการ', 'decide'], "มี 8 สาขาในกรุงเทพ (หน้าเว็บบริษัท)\nเปิดสาขาใหม่เมื่อเดือนก่อน", 'เห็นว่าร้านเพิ่งเปิดสาขาที่ 8 ขอสอบถามว่าตอนนี้ลูกค้าจองโต๊ะแต่ละสาขากันทางไหนครับ', "ช่วงเที่ยงมีลูกค้ารอคิวนานไหม\nใครดูแลระบบหน้าร้านตอนนี้\nเคยใช้ระบบจองมาก่อนหรือไม่"],
        ['บริษัท ตัวอย่างโลจิสติกส์ จำกัด', 'ขนส่งและคลังสินค้า', 'sales', 'talking', ['ตัวอย่างเทค|ระบบรับสายอัตโนมัติ', 'สมมติคลาวด์|ระบบเอกสารดิจิทัล'], ['กรุงเทพ'], 'refer', ['คุณธนา ตัวอย่าง', 'หัวหน้าลูกค้าสัมพันธ์', 'influence'], 'มีคนแนะนำว่าสายเข้าช่วงบ่ายเต็มบ่อย', 'คุณเอกแนะนำให้ติดต่อเรื่องสายลูกค้าช่วงบ่ายครับ ตอนนี้รับสายกันกี่คน', "สายที่ไม่ได้รับมีคนโทรกลับไหม\nลูกค้าโทรมาถามเรื่องอะไรมากที่สุด"],
        ['โรงพยาบาลตัวอย่างเวชการ', 'สุขภาพ', 'manager', 'talking', ['ตัวอย่างเทค|ระบบคอลเซ็นเตอร์'], ['องค์กรใหญ่'], 'event', ['คุณอรทัย ตัวอย่าง', 'ผู้จัดการศูนย์บริการ', 'decide'], 'พบกันที่งานสัมมนา สนใจเรื่องวัดเวลารอสาย', 'ต่อจากที่คุยกันในงานสัมมนาเรื่องเวลารอสาย ขอนัดดูตัวเลขจริงสัก 20 นาทีได้ไหมครับ', "ตอนนี้วัดเวลารอสายอย่างไร\nมีเจ้าหน้าที่รับสายกี่คนต่อกะ"],
        ['โรงแรมสมมติริเวอร์', 'โรงแรม', 'nida', 'new', ['สมมติคลาวด์|ระบบแจ้งซ่อม'], ['ท่องเที่ยว'], 'social', ['คุณปกรณ์ สมมติ', 'หัวหน้าช่าง', 'user'], 'โพสต์รับช่างเพิ่ม 3 ตำแหน่ง', null, null],
        ['บจก. ตัวอย่างอะไหล่ยนต์', 'ยานยนต์', 'sales', 'talking', ['สมมติคลาวด์|ระบบเอกสารดิจิทัล'], [], 'old', ['คุณสุเมธ ตัวอย่าง', 'เจ้าของกิจการ', 'decide'], 'เคยซื้อโปรแกรมบัญชีจากเราเมื่อ 2 ปีก่อน', 'ขอบคุณที่ใช้บริการมา 2 ปีครับ ขอถามเรื่องเอกสารใบสั่งซื้อว่ายังเดินแฟ้มอยู่ไหม', 'ใบสั่งซื้อผ่านกี่คนกว่าจะอนุมัติ'],
        ['สหกรณ์ตัวอย่างพัฒนา จำกัด', 'การเงิน', 'nida', 'new', ['ตัวอย่างเทค|ระบบจองคิว'], ['ต่างจังหวัด'], 'web', ['คุณพรทิพย์ ตัวอย่าง', 'ผู้จัดการ', 'decide'], 'สมาชิกส่วนใหญ่อายุเกิน 50 ปี เดินมาที่สาขาเอง (รายงานประจำปี)', 'อ่านรายงานประจำปีแล้วเห็นว่าสมาชิกมาที่สาขาเองเยอะ วันสิ้นเดือนต่อคิวกันอย่างไรครับ', "วันที่คนเยอะที่สุดรอนานแค่ไหน\nมีพื้นที่วางตู้หน้าสาขาไหม"],
        ['บริษัท สมมติบรรจุภัณฑ์ จำกัด', 'โรงงาน', 'manager', 'paused', ['ตัวอย่างเทค|บริการดูแลเครือข่าย'], ['องค์กรใหญ่'], 'inbound', ['คุณกิตติ สมมติ', 'หัวหน้าไอที', 'tech'], 'งบปีนี้หมดแล้ว ให้กลับไปคุยต้นปีงบประมาณใหม่', 'ปีนี้เริ่มตั้งงบไอทีหรือยังครับ', 'สัญญาเดิมหมดเมื่อไร'],
        ['คลินิกตัวอย่างยิ้มสวย', 'สุขภาพ', 'sales', 'new', [], ['กรุงเทพ'], 'social', ['คุณมินตรา ตัวอย่าง', null, null], null, null, null],
        ['โรงเรียนสมมติวิทยา', 'การศึกษา', null, 'new', ['สมมติคลาวด์|ระบบแจ้งซ่อม'], [], 'other', null, 'ได้รายชื่อมาจากสมาคมผู้ปกครอง', null, null],
        ['ร้านตัวอย่างกาแฟคั่ว', 'อาหารและเครื่องดื่ม', null, 'new', [], [], 'social', null, null, null, null],
        ['บริษัท ตัวอย่างประกันภัย จำกัด (มหาชน)', 'การเงิน', 'manager', 'closed', ['ตัวอย่างเทค|ระบบคอลเซ็นเตอร์'], ['องค์กรใหญ่'], 'refer', ['คุณศิริ ตัวอย่าง', 'จัดซื้อ', 'buy'], 'เซ็นสัญญากับเจ้าอื่นแล้ว 3 ปี', null, null],
    ];

    public const NORTH = [
        ['รีสอร์ตสมมติดอยหลวง', 'โรงแรม', 'north', 'new', ['ตัวอย่างเทค|บริการดูแลเครือข่าย'], ['เชียงใหม่'], 'web', ['คุณคำแก้ว สมมติ', 'ผู้จัดการทั่วไป', 'decide'], 'มี 3 สาขาบนดอย', 'เห็นรีวิวพูดถึงสัญญาณอินเทอร์เน็ตที่ห้องพัก ตอนนี้ใครดูแลให้ครับ', 'อินเทอร์เน็ตล่มบ่อยแค่ไหน'],
        ['บริษัท ตัวอย่างชาเหนือ จำกัด', 'อาหารและเครื่องดื่ม', 'nida', 'talking', [], [], 'event', null, null, null, null],
    ];

    public function run(): void
    {
        if (Vendor::exists() || Lead::exists()) {
            return;
        }
        $ws = Workspace::pluck('id', 'code');
        $who = fn (?string $k) => $k ? User::where('email', $k.'@example.com')->value('id') : null;
        $book = app(Playbook::class);
        $ws->each(fn ($id) => $book->live($id));
        $this->space($ws['MAIN'], self::VENDORS, self::LEADS, $who);
        $this->space($ws['NORTH'], ['ตัวอย่างเทค' => self::VENDORS['ตัวอย่างเทค']], self::NORTH, $who);
        $this->playbook($book);
    }

    /** ทีมหลักเผยแพร่ฉบับที่ 2 แล้ว ดีลตัวอย่างยังอ้างฉบับที่ 1 */
    private function playbook(Playbook $book): void
    {
        $was = auth()->user();
        auth()->setUser(User::where('email', 'manager@example.com')->first());
        $s = $book->start()->sections->firstWhere('item', 'follow');
        $book->save($s, $s->rev, ['body' => $s->body."\n\n## ข้อตกลงของทีมเรา\n\n- ส่งสรุปหลังโทรภายใน 17:00 ของวันเดียวกัน\n- ดีลที่ไม่มีงานในปฏิทิน คุยกันทุกเช้าวันจันทร์"]);
        $book->publish('เพิ่มข้อตกลงของทีมเรื่องการติดตาม');
        $was ? auth()->setUser($was) : auth()->forgetUser();
        AuditLog::where('action', 'like', 'playbook.%')->delete();
    }

    /** สายและอีเมลตัวอย่างของทีมหลัก */
    private function touches(Lead $l, int $i): void
    {
        $c = $l->contacts()->first();
        $rows = [
            1 => ['talked', 2, 'คุยเรื่องสายเข้าช่วงบ่าย มีคนรับ 3 คน พลาดวันละหลายสาย', 'high', 'ส่งตัวอย่างรายงานสายที่พลาด', 'โทรถามผลหลังดูรายงาน', 0, 'agreed', ['ช่วงบ่ายพลาดสายวันละประมาณ 20 สาย', 'อยากได้รายงานสายที่พลาดทุกวัน']],
            2 => ['talked', 5, 'อยากเห็นตัวเลขเวลารอสายจริง', 'some', null, 'นัดดูระบบที่ศูนย์บริการ', 3, 'team', ['ต้องการดูเวลารอสายแบบทันที']],
            4 => ['callback', 1, 'ติดประชุม ให้โทรกลับ', 'unasked', null, 'โทรกลับช่วงเช้า', 1, 'agreed', []],
            0 => ['noanswer', 1, null, null, null, 'โทรใหม่ช่วงบ่าย', -1, 'team', []],
        ];
        if ($l->workspace->code !== 'MAIN' || ! isset($rows[$i]) || ! $c) {
            return;
        }
        [$result, $ago, $note, $interest, $promise, $next, $in, $kind, $needs] = $rows[$i];
        $base = ['workspace_id' => $l->workspace_id, 'lead_id' => $l->id, 'contact_id' => $c->id];
        $call = Call::create($base + ['contact_name' => $c->name, 'user_id' => $l->owner_id, 'request_id' => (string) Str::uuid(), 'called_at' => now()->subDays($ago)->setTime(14, 5), 'result' => $result, 'note' => $note, 'promise' => $promise, 'next_step' => $next, 'follow_on' => today()->addDays($in), 'follow_kind' => $kind]);
        if ($interest) {
            $call->products()->sync($l->products()->pluck('products.id')->mapWithKeys(fn ($p) => [$p => ['interest' => $interest]])->all());
        }
        foreach ($needs as $t) {
            Fact::create(['workspace_id' => $l->workspace_id, 'lead_id' => $l->id, 'call_id' => $call->id, 'kind' => 'customer', 'text' => $t, 'said_by' => $c->name, 'said_via' => 'call', 'happened_on' => $call->called_at, 'created_by' => $l->owner_id]);
        }
        if ($i === 1) {
            $c->update(['mail_ok' => 'yes', 'mail_ok_on' => $call->called_at]);
            $e = Email::create($base + ['call_id' => $call->id, 'to_name' => $c->name, 'to_email' => $c->email, 'subject' => 'ตัวอย่างรายงานสายที่พลาด', 'body' => 'เรียน '.$c->name."\n\nส่งตัวอย่างรายงานตามที่คุยกัน", 'next_step' => $next, 'follow_on' => today(), 'follow_kind' => $kind, 'created_by' => $l->owner_id]);
            $e->items()->create(['kind' => 'todo', 'label' => 'ใบราคาสำหรับ 20 คู่สาย']);
        }
        app(ContactLog::class)->follow($l, $call);
        app(ContactLog::class)->sync($l);
    }

    /** ดีลตัวอย่าง 3 ขั้นของทีมหลัก สร้างผ่านบริการจริง ข้อมูลจึงตรงกับที่ผู้ใช้กดเอง */
    private function deals(Lead $l, int $i): void
    {
        if ($l->workspace->code !== 'MAIN' || ! in_array($i, [1, 2, 4], true)) {
            return;
        }
        $s = app(DealService::class);
        $cal = app(CalendarService::class);
        $was = auth()->user();
        auth()->setUser(User::find($l->owner_id));
        $c = $l->contacts()->first()->name;
        $day = fn (int $n) => today()->addDays($n)->toDateString();
        $base = ['workspace_id' => $l->workspace_id, 'lead_id' => $l->id];
        $say = fn (string $by, int $n, string $via = 'call') => ['said_by' => $by, 'said_via' => $via, 'happened_on' => $day($n)];
        $pids = $l->products()->orderByRaw("case when products.name like '%รับสาย%' then 0 else 1 end")->pluck('products.id');
        $call = $l->calls()->first()->id;
        $support = User::where('email', 'support@example.com')->value('id');
        if ($i === 1) {
            $d = $s->open($base + ['name' => 'ระบบรับสายอัตโนมัติ 12 สาขา', 'value' => 48000000], [$pids[0]]);
            foreach (['problem' => ['รับสายจาก 12 สาขาไม่ทันช่วงเช้า', $c, 'call'], 'impact' => ['พลาดสายราว 40 สายต่อวัน', $c, 'call'], 'decider' => ['กรรมการผู้จัดการเป็นคนอนุมัติ', $c, 'email'], 'users' => ['คุณชาญ ฝ่ายไอที ตรวจระบบเดิม', $c, 'call'], 'budget' => ['ตั้งงบไว้ไม่เกิน 500,000 บาท', $c, 'email'], 'timing' => ['อยากเริ่มใช้ก่อนสงกรานต์', $c, 'call']] as $k => [$t, $by, $via]) {
                $s->check($d, $k, 'ok', $t, null, $say($by, -2, $via));
            }
            $s->check($d, 'criteria', 'waiting', 'รอรายการจากฝ่ายไอที', null, null);
            $s->check($d, 'buying', 'guess', 'น่าจะต้องเทียบ 3 เจ้า', null, null);
            $s->move($d, 4, ['call_id' => $call, 'agree' => 'ขอดูตัวอย่างรายงาน', 'offer_on' => $day(-1), 'offer_docs' => 'ใบเสนอราคา QT-0012']);
            $s->plan($d, 0, ['blocker' => 'price', 'approach' => 'เทียบค่าเสียหายจากสายที่พลาด', 'next_step' => 'ส่งตารางเทียบ', 'next_type' => 'internal', 'assignee_id' => $l->owner_id, 'review_at' => today()->addDays(1), 'note' => null, 'playbook_no' => 1]);
            $s->plan($d->refresh(), 1, ['blocker' => 'tech', 'approach' => 'พาฝ่ายไอทีดูระบบจริง 30 นาที', 'next_step' => 'ขอรายการข้อกำหนดจากคุณชาญ', 'next_type' => 'meet', 'assignee_id' => $l->owner_id, 'review_at' => today()->addDays(2)->setTime(10, 30), 'note' => null, 'playbook_no' => 1]);
            $cal->create($base + ['deal_id' => $d->id, 'type' => 'internal', 'title' => 'เตรียมเอกสารสาธิต', 'starts_at' => today()->addDay()->setTime(13, 0), 'has_time' => true, 'assignee_id' => $support]);
        } elseif ($i === 2) {
            $d = $s->open($base + ['name' => 'คอลเซ็นเตอร์ศูนย์บริการ', 'value' => 125000000], [$pids[0]]);
            foreach (['problem' => 'ไม่รู้ว่าคนไข้รอสายนานเท่าไร', 'decider' => 'ผู้อำนวยการเป็นคนลงนาม', 'budget' => 'อนุมัติงบแล้ว 1,250,000 บาท'] as $k => $t) {
                $s->check($d, $k, 'ok', $t, null, $say($c, -4));
            }
            $s->move($d, 6, ['call_id' => $call, 'offer_on' => $day(-4), 'offer_docs' => 'ใบเสนอราคา QT-0009', 'agree_by' => $c, 'agree_on' => $day(-2), 'agree_via' => 'meet', 'close_ref' => 'PO-2569-0118', 'closed_on' => $day(-1)]);
            $p = $d->payments()->create(['label' => 'งวดที่ 1', 'amount' => 50000000, 'due_on' => $day(2)]);
            $d->payments()->create(['label' => 'งวดที่ 2', 'amount' => 75000000, 'due_on' => $day(30)]);
            $s->receive($p, ['request_id' => (string) Str::uuid(), 'amount' => 20000000, 'paid_on' => $day(0), 'method' => 'transfer', 'ref' => 'TR-0001']);
            $cal->create($base + ['deal_id' => $d->id, 'type' => 'deliver', 'title' => 'ติดตั้งและส่งมอบ', 'starts_at' => today()->addDays(9)->setTime(9, 0), 'has_time' => true, 'kind' => 'agreed', 'assignee_id' => $l->owner_id]);
        } else {
            $s->open($base + ['name' => 'เอกสารดิจิทัลฝ่ายบัญชี'], [$pids[0]]);
        }
        $was ? auth()->setUser($was) : auth()->forgetUser();
        // ข้อมูลตัวอย่างไม่ควรไปขึ้นเป็นแจ้งเตือนหรือประวัติการใช้งานจริง
        AuditLog::where('action', 'like', 'deal.%')->delete();
        Notice::where('topic', 'assigned')->delete();
        DB::table('notify_marks')->where('mark', 'like', 'assigned:%')->delete();
    }

    /** หลักฐานตัวอย่าง และเคสห้ามติดต่อ 1 คน */
    private function evidence(Lead $l, int $i): void
    {
        $base = ['workspace_id' => $l->workspace_id, 'lead_id' => $l->id];
        $c = $l->contacts()->first();
        if ($i === 0 && $l->workspace->code === 'MAIN') {
            $s = Source::create($base + ['kind' => 'web', 'title' => 'เกี่ยวกับเรา สมมติฟู้ดส์', 'url' => 'https://example.com/about', 'seen_on' => today()->subDays(3), 'body' => "ร้านอาหารในเครือ 8 สาขาทั่วกรุงเทพ\nเปิดสาขาที่ 8 เมื่อเดือนที่ผ่านมา", 'status' => 'ok', 'decided_at' => now()->subDays(3), 'decided_by' => $l->owner_id, 'created_by' => $l->owner_id]);
            Source::create($base + ['kind' => 'web', 'title' => 'ข่าวเปิดสาขาใหม่', 'url' => 'https://example.com/news', 'seen_on' => today(), 'body' => 'ข้อความร่างที่ยังไม่ได้ตรวจ', 'created_by' => $l->owner_id]);
            Fact::create($base + ['kind' => 'source', 'text' => 'มี 8 สาขาในกรุงเทพ', 'source_id' => $s->id, 'created_by' => $l->owner_id]);
            Fact::create($base + ['kind' => 'customer', 'text' => 'ช่วงเที่ยงวันศุกร์ลูกค้ารอคิวเกิน 30 นาที', 'said_by' => $c->name, 'said_via' => 'call', 'happened_on' => today()->subDays(2), 'created_by' => $l->owner_id]);
            Fact::create($base + ['kind' => 'guess', 'text' => 'น่าจะยังจดคิวบนกระดาษทุกสาขา', 'created_by' => $l->owner_id]);
        }
        if ($i === 1 && $l->workspace->code === 'MAIN') {
            $c->update(['got_on' => today()->subDays(26)]);
        }
        if ($l->status === 'closed' && $c) {
            app(DoNotContact::class)->contact($l, $c, 'ask', 'บอกทางโทรศัพท์ว่าไม่ต้องโทรมาอีก');
            // ข้อมูลตัวอย่างไม่ควรไปขึ้นเป็นแจ้งเตือนหรือประวัติการใช้งานจริง
            AuditLog::where('action', 'dnc.set')->delete();
            Notice::where('topic', 'dnc')->delete();
            DB::table('notify_marks')->where('mark', 'like', 'dnc:%')->delete();
        }
    }

    private function space(int $ws, array $vendors, array $leads, \Closure $who): void
    {
        $named = fn (string $c, string $n) => $c::firstOrCreate(['workspace_id' => $ws, 'name' => $n])->id;
        $products = [];
        foreach ($vendors as $v => [$about, $items]) {
            $vid = Vendor::create(['workspace_id' => $ws, 'name' => $v, 'about' => $about, 'is_active' => true])->id;
            foreach ($items as [$name, $cat, $price, $detail, $fit]) {
                $products[$v.'|'.$name] = Product::create(['workspace_id' => $ws, 'vendor_id' => $vid, 'product_category_id' => $named(ProductCategory::class, $cat), 'name' => $name, 'price_text' => $price, 'detail' => $detail, 'fit' => $fit, 'is_active' => true, 'on_web' => true])->id;
            }
        }
        foreach ($leads as $i => [$company, $ind, $owner, $status, $has, $tags, $source, $c, $note, $opener, $ask]) {
            $l = Lead::create(['workspace_id' => $ws, 'company' => $company, 'industry_id' => $named(Industry::class, $ind), 'about' => $opener ? 'ธุรกิจ'.$ind.' ข้อมูลสมมติสำหรับลองใช้ระบบ' : null, 'source' => $source, 'status' => $status,
                'owner_id' => $who($owner), 'note' => $note, 'opener' => $opener, 'questions' => $ask]);
            $l->tags()->sync(array_map(fn ($t) => $named(Tag::class, $t), $tags));
            $l->products()->sync(array_map(fn ($p) => $products[$p], $has));
            if ($c) {
                $l->contacts()->create(['workspace_id' => $ws, 'name' => $c[0], 'title' => $c[1], 'role' => $c[2], 'phone' => $c[1] ? sprintf('08%d-000-%04d', $ws % 10, $i) : null, 'email' => 'contact'.$ws.$i.'@example.com', 'origin' => 'ข้อมูลตัวอย่าง', 'is_main' => true]);
            }
            $this->evidence($l, $i);
            $this->touches($l, $i);
            app(LeadService::class)->refresh($l);
            $this->deals($l, $i);
        }
    }
}
