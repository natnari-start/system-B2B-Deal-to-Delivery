<?php

namespace App\Support\Notify;

use App\Support\Permissions;

/** เรื่องที่แจ้งเตือนทั้งหมดอยู่ที่นี่ที่เดียว ใครได้รับดูจากสิทธิ์ ไม่ได้ดูจากชื่อบทบาท */
class Topics
{
    /**
     * now = แจ้งทันที / day = รวมส่งตอนเช้า
     * to = มีสิทธิ์ข้อใดข้อหนึ่ง / own = เจ้าของรายการได้ด้วยแม้ไม่มีสิทธิ์ใน to / private = ไม่ส่งเข้ากลุ่ม
     * days = จำนวนวันที่แก้ได้ [ค่าเริ่มต้น, คำอธิบาย]
     */
    public const ALL = [
        'lead' => ['label' => 'ได้รับมอบหมายลีด', 'kind' => 'now', 'to' => [], 'own' => true, 'private' => true, 'icon' => 'building-check', 'tint' => 'primary', 'who' => 'คนที่ได้รับลีด'],
        'web' => ['label' => 'มีคนสนใจจากหน้าเว็บ', 'kind' => 'now', 'to' => [Permissions::MANAGE], 'own' => true, 'private' => true, 'icon' => 'globe2', 'tint' => 'success', 'who' => 'ผู้ดูแลลีด และผู้จัดการทีม'],
        'member' => ['label' => 'มีสมาชิกใหม่เข้าร่วม', 'kind' => 'now', 'to' => [Permissions::TEAM], 'icon' => 'person-check', 'tint' => 'success', 'who' => 'เจ้าของระบบและผู้จัดการทีม'],
        'task' => ['label' => 'งานวันนี้ วันทบทวนแผน และงานเลยกำหนด', 'kind' => 'day', 'to' => [], 'own' => true, 'private' => true, 'icon' => 'calendar-check', 'tint' => 'primary', 'who' => 'ผู้รับผิดชอบงาน', 'days' => ['0', 'ก่อนถึงวัน'], 'unit' => 'งาน', 'url' => ['tasks.index', []]],
        'assigned' => ['label' => 'ได้รับมอบหมายงาน', 'kind' => 'now', 'to' => [], 'own' => true, 'private' => true, 'icon' => 'clipboard-plus', 'tint' => 'info', 'who' => 'ผู้รับผิดชอบงาน'],
        'idle' => ['label' => 'ดีลไม่มีงานถัดไป', 'kind' => 'day', 'to' => [], 'own' => true, 'private' => true, 'icon' => 'signpost-split', 'tint' => 'warning', 'who' => 'ผู้ดูแลลีด', 'days' => ['1', 'ไม่มีงานมาแล้ว'], 'unit' => 'ดีล', 'url' => ['deals.index', ['k' => 'idle']]],
        'quiet' => ['label' => 'ลูกค้าเงียบเกินกำหนด', 'kind' => 'day', 'to' => [Permissions::MANAGE], 'own' => true, 'private' => true, 'icon' => 'chat-dots', 'tint' => 'warning', 'who' => 'ผู้ดูแลลีด และผู้จัดการทีม', 'days' => ['14', 'ไม่ได้คุยมาแล้ว'], 'unit' => 'ดีล', 'url' => ['deals.index', ['k' => 'quiet']]],
        'pay' => ['label' => 'งวดชำระใกล้ครบกำหนด', 'kind' => 'day', 'to' => [Permissions::MANAGE], 'own' => true, 'private' => true, 'icon' => 'cash-coin', 'tint' => 'warning', 'who' => 'ผู้ดูแลลีด และผู้จัดการทีม', 'days' => ['3,0', 'ก่อนครบกำหนด'], 'unit' => 'งวด', 'url' => ['deals.index', ['k' => 'due']]],
        'dnc' => ['label' => 'มีคนขอไม่ให้ติดต่อ', 'kind' => 'now', 'to' => [Permissions::MANAGE], 'own' => true, 'private' => true, 'icon' => 'slash-circle', 'tint' => 'danger', 'who' => 'ผู้ดูแลลีด และผู้จัดการทีม'],
        'inform' => ['label' => 'ใกล้ครบกำหนดแจ้งเจ้าของข้อมูล', 'kind' => 'day', 'to' => [Permissions::MANAGE], 'own' => true, 'private' => true, 'icon' => 'envelope-paper', 'tint' => 'warning', 'who' => 'ผู้ดูแลลีด และผู้จัดการทีม', 'days' => ['7,1', 'ก่อนครบ 30 วัน'], 'unit' => 'คน', 'url' => ['leads.index', ['k' => 'inform']]],
        'forget' => ['label' => 'ใกล้ลบข้อมูลผู้ติดต่ออัตโนมัติ', 'kind' => 'day', 'to' => [Permissions::MANAGE], 'private' => true, 'icon' => 'person-x', 'tint' => 'warning', 'who' => 'เจ้าของระบบและผู้จัดการทีม', 'url' => ['leads.index', ['k' => 'forget']]],
        'invite' => ['label' => 'คำเชิญใกล้หมดอายุ', 'kind' => 'day', 'to' => [Permissions::TEAM], 'icon' => 'envelope-exclamation', 'tint' => 'warning', 'who' => 'เจ้าของระบบและผู้จัดการทีม', 'days' => ['1', 'ก่อนหมดอายุ'], 'unit' => 'คำเชิญ', 'url' => ['settings.team.index', []]],
        'backup' => ['label' => 'ไม่ได้สำรองข้อมูลนานแล้ว', 'kind' => 'day', 'to' => [Permissions::SETTINGS], 'private' => true, 'icon' => 'database-exclamation', 'tint' => 'danger', 'who' => 'เจ้าของระบบ', 'days' => ['14', 'ไม่ได้สำรองเกิน'], 'url' => ['settings.backup', []]],
    ];

    /** @return array{bell: bool, line: bool, telegram: bool, days: array<int, int>} */
    public static function rule(string $topic): array
    {
        $r = (json_decode((string) setting('notify.rules', '{}'), true) ?: [])[$topic] ?? [];

        return ['bell' => (bool) ($r['bell'] ?? 1), 'line' => (bool) ($r['line'] ?? 1), 'telegram' => (bool) ($r['telegram'] ?? 1), 'days' => self::days($r['days'] ?? (self::ALL[$topic]['days'][0] ?? ''))];
    }

    /** "7,3,1" → [7, 3, 1] ไม่เกิน 5 ค่า @return array<int, int> */
    public static function days(string $s): array
    {
        $n = array_filter(array_map('trim', explode(',', $s)), fn ($x) => preg_match('/^\d{1,3}$/', $x));
        $n = array_values(array_unique(array_map('intval', $n)));
        rsort($n);

        return array_slice($n, 0, 5);
    }
}
