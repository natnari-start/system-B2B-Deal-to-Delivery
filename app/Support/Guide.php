<?php

namespace App\Support;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * คู่มือการใช้งานในระบบ เนื้อหาอยู่ที่ resources/views/guide/topics/{key}.blade.php
 * ใครเห็นหัวข้อไหนดูจากสิทธิ์เดียวกับหน้าจอนั้น ชื่อปุ่มและเมนูในคู่มือถูกตรวจด้วย GuideTest
 */
class Guide
{
    public const GROUPS = ['start' => ['เริ่มต้นใช้งาน', 'flag'], 'sale' => ['งานขาย', 'building'], 'team' => ['ทีมและพื้นที่ทำงาน', 'people'], 'admin' => ['เจ้าของระบบ', 'gear']];

    /** key => [ชื่อ, ไอคอน, หมวด, สรุป, คำค้น, มีสิทธิ์ข้อใดข้อหนึ่ง ([] = ทุกคน)] */
    public const TOPICS = [
        'login' => ['เข้าสู่ระบบและรหัสผ่าน', 'box-arrow-in-right', 'start', 'รับคำเชิญ เปลี่ยนรหัส และลืมรหัสผ่าน', 'login พาสเวิร์ด อีเมล', []],
        'navigation' => ['หาเมนูและปรับหน้าจอ', 'grid', 'start', 'ค้นหาแล้วสั่งงาน สลับพื้นที่ หน้าจอมืด และตัวหนังสือใหญ่', 'มือถือ ctrl k ธีมมืด', []],
        'notify' => ['แจ้งเตือน LINE และ Telegram', 'bell', 'start', 'ผูกมือถือ และเลือกเรื่องที่อยากรับ', 'กระดิ่ง ไลน์', []],
        'leads' => ['เพิ่มลีดและเตรียมก่อนโทร', 'building', 'sale', 'กรอกให้ครบ 5 ข้อ แล้วโทรได้เลย', 'บริษัท ลูกค้า ผู้ติดต่อ บทเปิดสาย', [Permissions::LEADS]],
        'calls' => ['บันทึกการโทร', 'telephone', 'sale', 'จดผลหลังวางสาย ความสนใจ และวันติดตาม', 'โทร สาย นัด ติดตาม นำเสนอ', [Permissions::LEADS]],
        'emails' => ['เขียนและส่งอีเมล', 'envelope', 'sale', 'สรุปหลังโทร แนบเอกสาร และขออนุญาตก่อนส่ง', 'ร่าง แนบไฟล์ ไม่รับการติดต่อ', [Permissions::LEADS]],
        'deals' => ['ทำดีลให้ปิดได้', 'briefcase', 'sale', 'ขั้นการขาย ความพร้อม 9 เรื่อง แผน และงวดชำระ', 'ปิดการขาย งวด รับเงิน แผน ส่งมอบ', [Permissions::LEADS]],
        'tasks' => ['ใช้ปฏิทินและงาน', 'calendar3', 'sale', 'นัดลูกค้า เลื่อน มอบหมาย และบันทึกผล', 'นัดหมาย งานค้าง เลยกำหนด', []],
        'reports' => ['อ่านหน้าหลักและรายงาน', 'bar-chart', 'sale', 'ตัวเลขมาจากไหน ดูย้อนหลัง พิมพ์ และส่งออก', 'สรุป ยอดขาย excel พิมพ์ ลูกค้าเงียบ', [Permissions::LEADS]],
        'playbook' => ['ใช้และแก้คู่มือขาย', 'journal-bookmark', 'sale', '7 หมวด จุดติด 8 แบบ ร่าง เผยแพร่ และนำเข้าจาก Notion', 'สคริปต์ บทขาย ข้อโต้แย้ง playbook', []],
        'ai' => ['ให้ AI ช่วยงานขาย', 'stars', 'sale', 'บรีฟ แยกโน้ต ร่างอีเมล วิเคราะห์ดีล และข้อมูลที่ส่งออก', 'ปัญญาประดิษฐ์ openrouter คีย์ โมเดล', [Permissions::LEADS]],
        'web' => ['หน้าเว็บและคำขอจากลูกค้า', 'globe2', 'sale', 'เอาสินค้าขึ้นเว็บ รับฟอร์ม และโทรกลับ', 'เว็บไซต์ ฟอร์ม ลูกค้าสนใจ รูปสินค้า', [Permissions::LEADS]],
        'evidence' => ['เก็บหลักฐานและแหล่งข้อมูล', 'patch-check', 'sale', 'ดึงเว็บลูกค้า อนุมัติ และแยกเรื่องจริงกับเรื่องที่คาดเอง', 'ที่มา อ้างอิง เว็บ pdf', [Permissions::LEADS]],
        'dnc' => ['ห้ามติดต่อและแจ้งเจ้าของข้อมูล', 'slash-circle', 'sale', 'ลูกค้าขอไม่ให้โทรต้องทำอะไร และบทพูดสายแรก', 'pdpa ข้อมูลส่วนบุคคล คัดค้าน', [Permissions::LEADS]],
        'import' => ['นำเข้าลีดจาก Excel', 'file-earmark-arrow-up', 'sale', 'ใส่หลายรายครั้งเดียว ระบบบอกรายที่ซ้ำ', 'อัปโหลด csv ซ้ำ', [Permissions::MANAGE]],
        'manage' => ['โอน รวม และลบลีด', 'arrow-left-right', 'sale', 'เปลี่ยนผู้ดูแล รวมรายซ้ำ และตั้งตัวเลือก', 'ลาออก ซ้ำ แท็ก อุตสาหกรรม', [Permissions::MANAGE]],
        'catalog' => ['ใช้แคตตาล็อกสินค้า', 'box-seam', 'sale', 'หาสินค้าไปคุย และเพิ่มสินค้าของทีม', 'บริการ บริษัทเจ้าของ ราคา', []],
        'team' => ['เชิญและดูแลสมาชิก', 'people', 'team', 'ส่งคำเชิญ เปลี่ยนบทบาท และเอาออก', 'พนักงาน เซลส์ ลิงก์', [Permissions::TEAM]],
        'spaces' => ['พื้นที่ทำงานและสิทธิ์', 'layers', 'team', 'แยกข้อมูลแต่ละทีม และบทบาททำอะไรได้', 'workspace บทบาท', [Permissions::SETTINGS]],
        'setup' => ['ตั้งระบบครั้งแรก', 'rocket-takeoff', 'admin', 'สิ่งที่ต้องตั้งก่อนให้ทีมเริ่มใช้', 'เริ่มต้น ติดตั้ง', [Permissions::SETTINGS]],
        'mail' => ['ตั้งอีเมลของระบบ', 'envelope-at', 'admin', 'ใส่ SMTP และแก้เมื่อส่งไม่ออก', 'smtp gmail', [Permissions::SETTINGS]],
        'backup' => ['สำรองและอัปเดต', 'database-down', 'admin', 'ดูแลข้อมูลและเวอร์ชันของระบบ', 'กู้คืน เวอร์ชัน', [Permissions::SETTINGS]],
    ];

    /** ลำดับที่ควรอ่านของแต่ละบทบาท */
    public const PATHS = ['owner' => ['setup', 'mail', 'spaces', 'team', 'catalog', 'web', 'leads', 'calls', 'deals', 'dnc', 'backup'], 'manager' => ['catalog', 'leads', 'calls', 'emails', 'deals', 'tasks', 'reports', 'playbook', 'ai', 'web', 'dnc', 'import', 'manage', 'team'], 'sales' => ['login', 'leads', 'calls', 'emails', 'deals', 'tasks', 'reports', 'playbook', 'ai', 'evidence', 'dnc', 'catalog'], 'support' => ['login', 'tasks', 'catalog', 'navigation', 'notify']];

    /** หน้าที่เปิดอยู่ => หัวข้อ ไล่จากบนลงล่าง */
    public const ROUTES = [
        'home' => 'navigation', 'web.*' => 'web', 'catalog.web*' => 'web', 'settings.web*' => 'web', 'leads.import*' => 'import', 'leads.merge' => 'manage', 'leads.*' => 'leads', 'sources.*' => 'evidence', 'calls.*' => 'calls', 'emails.*' => 'emails', 'dnc.*' => 'dnc', 'deals.*' => 'deals', 'tasks.*' => 'tasks', 'playbook.*' => 'playbook', 'reports.*' => 'reports', 'settings.notion' => 'playbook', 'ai.*' => 'ai', 'settings.ai*' => 'ai', 'settings.privacy' => 'dnc', 'catalog.*' => 'catalog', 'settings.lists*' => 'manage', 'account*' => 'login', 'notices.*' => 'notify', 'settings.team.*' => 'team', 'settings.workspaces.*' => 'spaces', 'settings.roles.*' => 'spaces', 'settings.users.*' => 'login',
        'settings.mail' => 'mail', 'settings.notify' => 'notify', 'settings.backup' => 'backup', 'settings.audit.*' => 'backup', 'settings.*' => 'setup',
    ];

    public static function can(string $key, ?User $u = null): bool
    {
        $need = self::TOPICS[$key][5] ?? null;

        return $need !== null && ($need === [] || Gate::forUser($u ?? auth()->user())->any($need));
    }

    /** @return array<string, array{key: string, title: string, icon: string, group: string, sub: string, kw: string}> */
    public static function topics(?User $u = null): array
    {
        $out = [];
        foreach (self::TOPICS as $k => $t) {
            if (self::can($k, $u)) {
                $out[$k] = ['key' => $k, 'title' => $t[0], 'icon' => $t[1], 'group' => $t[2], 'sub' => $t[3], 'kw' => $t[4]];
            }
        }

        return $out;
    }

    /** หัวข้อแยกหมวด ไม่มีหัวข้อไม่แสดงหมวด */
    public static function grouped(?User $u = null): array
    {
        $t = collect(self::topics($u))->groupBy('group');

        return array_filter(array_map(fn ($g, $k) => ['label' => $g[0], 'icon' => $g[1], 'items' => $t->get($k, collect())->all()], self::GROUPS, array_keys(self::GROUPS)), fn ($g) => $g['items'] !== []);
    }

    public static function path(User $u): array
    {
        $t = self::topics($u);

        return array_values(array_filter(array_map(fn ($k) => $t[$k] ?? null, self::PATHS[$u->roleIn()?->key] ?? ['login', 'navigation'])));
    }

    /** คู่มือของหน้าที่เปิดอยู่ ไม่มีสิทธิ์อ่านหัวข้อนั้นไปหน้ารวม */
    public static function here(): string
    {
        foreach (self::ROUTES as $p => $k) {
            if (request()->routeIs($p)) {
                return self::can($k) ? route('guide.show', $k) : route('guide.index');
            }
        }

        return route('guide.index');
    }

    /** บทบาทที่ใช้หัวข้อนี้ได้ตามสิทธิ์ที่ตั้งไว้ตอนนี้ @return array<int, string> ว่าง = ทุกคน */
    public static function roles(string $key): array
    {
        if (self::TOPICS[$key][5] === []) {
            return [];
        }

        return Role::orderBy('sort')->get()->filter(fn ($r) => $r->key === 'owner' || collect(self::TOPICS[$key][5])->contains(fn ($p) => $p !== Permissions::SETTINGS && $r->allows($p)))->pluck('label')->all();
    }
}
