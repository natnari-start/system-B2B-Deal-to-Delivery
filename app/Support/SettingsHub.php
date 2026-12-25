<?php

namespace App\Support;

use App\Models\User;

/** หน้าตั้งค่าแบบหมวด (เมนู "ตั้งค่า" เมนูเดียว) เพิ่มหัวข้อที่นี่ที่เดียว เมนูย่อยและช่องค้นหาตามให้เอง ไม่ระบุ can = เจ้าของระบบเท่านั้น */
class SettingsHub
{
    public const GROUPS = [
        ['key' => 'team', 'label' => 'ทีมงาน', 'icon' => 'people', 'desc' => 'สมาชิก คำเชิญ พื้นที่ทำงาน บัญชี และสิทธิ์', 'items' => [
            ['label' => 'ทีมและคำเชิญ', 'icon' => 'people', 'route' => 'settings.team.index', 'can' => Permissions::TEAM],
            ['label' => 'พื้นที่ทำงาน', 'icon' => 'layers', 'route' => 'settings.workspaces.index'],
            ['label' => 'บัญชีผู้ใช้', 'icon' => 'person-gear', 'route' => 'settings.users.index'],
            ['label' => 'บทบาทและสิทธิ์', 'icon' => 'shield-lock', 'route' => 'settings.roles.index'],
        ]],
        ['key' => 'sale', 'label' => 'งานขาย', 'icon' => 'list-check', 'desc' => 'อุตสาหกรรม แท็ก หมวดสินค้า หน้าเว็บ AI และข้อความแจ้งเจ้าของข้อมูล', 'items' => [
            ['label' => 'รายการตัวเลือก', 'icon' => 'tags', 'route' => 'settings.lists', 'can' => Permissions::MANAGE],
            ['label' => 'หน้าเว็บแคตตาล็อก', 'icon' => 'globe2', 'route' => 'settings.web'],
            ['label' => 'AI', 'icon' => 'stars', 'route' => 'settings.ai'],
            ['label' => 'เชื่อมกับ Notion', 'icon' => 'journal-arrow-down', 'route' => 'settings.notion'],
            ['label' => 'แจ้งเจ้าของข้อมูล', 'icon' => 'shield-check', 'route' => 'settings.privacy'],
        ]],
        ['key' => 'channel', 'label' => 'อีเมลและแจ้งเตือน', 'icon' => 'envelope', 'desc' => 'SMTP สำหรับส่งคำเชิญ กระดิ่ง LINE และ Telegram', 'items' => [
            ['label' => 'อีเมลของระบบ', 'icon' => 'envelope-at', 'route' => 'settings.mail'],
            ['label' => 'แจ้งเตือน', 'icon' => 'bell', 'route' => 'settings.notify'],
        ]],
        ['key' => 'look', 'label' => 'หน้าตา', 'icon' => 'palette', 'desc' => 'ชื่อองค์กร โลโก้ สี และรูปภาพ', 'items' => [
            ['label' => 'ข้อมูลองค์กรและโลโก้', 'icon' => 'building', 'route' => 'settings.org'],
            ['label' => 'สีของระบบ', 'icon' => 'palette', 'route' => 'settings.appearance'],
            ['label' => 'รูปภาพระบบ', 'icon' => 'images', 'route' => 'settings.images'],
        ]],
        ['key' => 'system', 'label' => 'ดูแลระบบ', 'icon' => 'hdd-stack', 'desc' => 'สำรองข้อมูล และดูว่าใครทำอะไร', 'items' => [
            ['label' => 'สำรองข้อมูล', 'icon' => 'database-down', 'route' => 'settings.backup'],
            ['label' => 'บันทึกการใช้งาน', 'icon' => 'clock-history', 'route' => 'settings.audit.index', 'can' => Permissions::AUDIT],
        ]],
    ];

    public static function groups(?User $user = null): array
    {
        $user ??= auth()->user();
        if (! $user) {
            return [];
        }
        $out = [];
        foreach (self::GROUPS as $g) {
            $all = count($g['items']);
            $g['items'] = array_values(array_map(function ($i) {
                $base = str_ends_with($i['route'], '.index') ? substr($i['route'], 0, -6).'.*' : $i['route'];

                return $i + ['url' => route($i['route']), 'current' => request()->routeIs($i['route'], $base), 'badge' => 0];
            }, array_filter($g['items'], fn ($i) => $user->can($i['can'] ?? Permissions::SETTINGS))));
            if ($g['items']) {
                // เปิดได้ไม่ครบทุกหัวข้อ บอกเฉพาะที่เปิดได้
                $g['desc'] = count($g['items']) < $all ? implode(' ', array_column($g['items'], 'label')) : $g['desc'];
                $out[] = $g + ['current' => collect($g['items'])->contains('current', true), 'badge' => 0];
            }
        }

        return $out;
    }

    /** หัวข้อของหน้าที่เปิดอยู่ (null = ไม่ได้อยู่ในหน้าตั้งค่า) */
    public static function current(?User $user = null): ?array
    {
        foreach (self::groups($user) as $g) {
            foreach ($g['items'] as $i) {
                if ($i['current']) {
                    return ['group' => $g, 'item' => $i];
                }
            }
        }

        return null;
    }
}
