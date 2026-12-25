<?php

namespace App\Support;

/** สิทธิ์ทั้งหมดของระบบอยู่ที่นี่ที่เดียว ชื่อ key คือชื่อ Gate ที่ใช้ทั้งใน route, controller และ @can */
class Permissions
{
    /** ตั้งค่าทั้งระบบเป็นของเจ้าของเท่านั้น จึงไม่อยู่ในรายการที่เปิดปิดได้ */
    public const SETTINGS = 'settings_manage';

    /** เห็นเมนูตั้งค่า: มีหัวข้อที่เปิดได้อย่างน้อย 1 หัวข้อ */
    public const HUB = 'settings_open';

    /** เห็นลีดของทีม: แก้ของตัวเองได้ หรือดูแลทั้งทีม */
    public const LEADS = 'lead_view';

    /** เพิ่มลีด และแก้ลีดที่ตัวเองดูแล */
    public const EDIT = 'lead_edit';

    /** แก้ลีดทุกคน โอน รวม ลบ นำเข้า */
    public const MANAGE = 'lead_manage';

    public const CATALOG = 'catalog_manage';

    public const TEAM = 'team_manage';

    public const AUDIT = 'audit_view';

    /** เพิ่มสิทธิ์ใหม่ทุกครั้งต้องมี migration ใส่ค่าเริ่มต้นให้บทบาทเดิมด้วย (BaseSeeder ใส่ให้เฉพาะบทบาทที่เพิ่งสร้าง) */
    public const ALL = [
        self::EDIT => ['เพิ่มและแก้ลีดของตัวเอง', 'เห็นลีดทั้งทีม แต่แก้ได้เฉพาะที่ตัวเองดูแล'],
        self::MANAGE => ['ดูแลลีดทั้งทีม', 'แก้ลีดของทุกคน โอน รวม ลบ นำเข้า Excel อุตสาหกรรม และแท็ก'],
        self::CATALOG => ['แก้แคตตาล็อกและคู่มือขาย', 'เพิ่มและแก้สินค้า บริษัทเจ้าของ แก้ร่างและเผยแพร่คู่มือขาย'],
        self::TEAM => ['เชิญและดูแลสมาชิก', 'ส่งคำเชิญ เปลี่ยนบทบาท และเอาคนออกจากพื้นที่ทำงาน'],
        self::AUDIT => ['ดูบันทึกการใช้งาน', 'เห็นว่าใครทำอะไรในพื้นที่ทำงานนี้'],
    ];

    /** ค่าเริ่มต้นตอนติดตั้ง */
    public const ROLES = [
        'owner' => ['เจ้าของระบบ', []],
        'manager' => ['ผู้จัดการทีม', [self::EDIT, self::MANAGE, self::CATALOG, self::TEAM, self::AUDIT]],
        'sales' => ['เซลส์', [self::EDIT]],
        'support' => ['ทีมสนับสนุน', []],
    ];
}
