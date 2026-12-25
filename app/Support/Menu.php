<?php

namespace App\Support;

use App\Models\Activity;
use App\Models\User;
use App\Models\WebInquiry;
use App\Services\Theme;
use App\Services\WorkspaceContext;
use App\Support\Ui\Ui;

/**
 * เมนูของระบบที่เดียว ป้อนให้ rail, แผงเมนูย่อย, เมนูล่าง, แผ่นเมนูมือถือ และค้นหา Ctrl K
 * เงื่อนไข visible ต้องใช้ Gate เดียวกับ route เมนูที่เห็นจึงกดเข้าได้จริงเสมอ
 */
class Menu
{
    public static function items(?User $user): array
    {
        if (! $user) {
            return [];
        }
        $key = 'sb.menu.'.$user->getKey();
        if (request()->attributes->has($key)) {
            return request()->attributes->get($key);
        }

        $out = [];
        foreach (static::definition($user) as $item) {
            if (isset($item['children'])) {
                $item['children'] = array_values(array_map(fn ($c) => static::decorate($c), array_filter($item['children'], fn ($c) => $c['visible'] ?? true)));
                if (! $item['children']) {
                    continue;
                }
                $item['url'] = $item['children'][0]['url'];
                $item['active'] = collect($item['children'])->contains('active', true);
                $item['badge'] = (int) collect($item['children'])->sum('badge');
            } elseif ($item['visible'] ?? true) {
                $item = static::decorate($item);
            } else {
                continue;
            }
            $out[] = $item;
        }
        if ($user->can(Permissions::HUB)) {
            $out[] = ['key' => 'settings', 'label' => 'ตั้งค่า', 'icon' => 'gear', 'tile' => 'slate', 'bottom' => true, 'url' => route('settings.index'), 'active' => request()->routeIs('settings.*'), 'badge' => 0];
        }
        request()->attributes->set($key, $out);

        return $out;
    }

    /** หมวด > เมนูย่อย ของหน้าที่เปิดอยู่ */
    public static function trail(?User $user): ?array
    {
        foreach (static::items($user) as $item) {
            if (empty($item['active']) || $item['key'] === 'home' || ! empty($item['bottom'])) {
                continue;
            }
            $child = collect($item['children'] ?? [])->firstWhere('active', true);

            return ['group' => $item['label'], 'icon' => $item['icon'], 'group_url' => $item['url'], 'label' => $child['label'] ?? null, 'url' => $child['url'] ?? null];
        }

        return null;
    }

    /** ทุกลิงก์แบบแบน สำหรับช่องค้นหา */
    public static function flat(?User $user): array
    {
        $rows = [];
        foreach (static::items($user) as $item) {
            if ($item['key'] === 'settings') {
                foreach (SettingsHub::groups($user) as $g) {
                    foreach ($g['items'] as $c) {
                        $rows[] = ['group' => 'ตั้งค่า: '.$g['label'], 'label' => $c['label'], 'icon' => $c['icon'], 'url' => $c['url']];
                    }
                }

                continue;
            }
            foreach ($item['children'] ?? [$item] as $c) {
                $rows[] = ['group' => $item['label'], 'label' => $c['label'], 'icon' => $c['icon'] ?? $item['icon'], 'url' => $c['url']];
            }
        }
        if ($user && $user->can(Permissions::LEADS) && app(WorkspaceContext::class)->current()) {
            foreach (Reports::ALL as $k => $r) {
                $rows[] = ['group' => 'รายงาน', 'label' => $r['label'], 'icon' => $r['icon'], 'url' => route('reports.show', $k), 'keywords' => 'รายงาน '.$r['kw']];
            }
        }
        foreach ($user ? Guide::topics($user) : [] as $t) {
            $rows[] = ['group' => 'วิธีใช้', 'label' => $t['title'], 'icon' => $t['icon'], 'url' => route('guide.show', $t['key']), 'keywords' => 'คู่มือ วิธีใช้ '.$t['kw']];
        }
        $rows[] = ['group' => 'บัญชี', 'label' => 'แจ้งเตือน', 'icon' => 'bell', 'url' => route('notices.index'), 'keywords' => 'กระดิ่ง line telegram'];
        $rows[] = ['group' => 'บัญชี', 'label' => 'บัญชีของฉัน', 'icon' => 'person-circle', 'url' => route('account'), 'keywords' => 'รหัสผ่าน โปรไฟล์'];

        return $rows;
    }

    /** คำสั่งด่วนใน Ctrl K เฉพาะที่ผู้ใช้คนนี้ทำได้ */
    public static function actions(?User $user): array
    {
        $set = (bool) $user?->can(Permissions::SETTINGS);
        $team = (bool) $user?->can(Permissions::TEAM);

        $on = app(WorkspaceContext::class)->current() !== null;
        $lead = (bool) $user?->can(Permissions::LEADS) && $on;
        $all = (bool) $user?->can(Permissions::MANAGE) && $on;
        $cat = (bool) $user?->can(Permissions::CATALOG) && $on;

        return array_values(array_filter([
            ['label' => 'บันทึกการโทร', 'icon' => 'telephone-plus', 'url' => route('calls.pick'), 'key' => 'T', 'kw' => 'โทร สาย จดสาย', 'visible' => $lead],
            ['label' => 'เพิ่มงานในปฏิทิน', 'icon' => 'calendar-plus', 'url' => route('tasks.create'), 'kw' => 'นัด ประชุม งาน เตือน', 'visible' => $on],
            ['label' => 'เพิ่มลีด', 'icon' => 'building-add', 'url' => route('leads.create'), 'key' => 'N', 'kw' => 'บริษัท ลูกค้า ใหม่ lead', 'visible' => $lead],
            ['label' => 'นำเข้าลีดจาก Excel', 'icon' => 'file-earmark-arrow-up', 'url' => route('leads.import'), 'kw' => 'import อัปโหลด', 'visible' => $all],
            ['label' => 'เพิ่มสินค้า', 'icon' => 'box-seam', 'url' => route('catalog.index', ['open' => 'productForm']), 'kw' => 'บริการ แคตตาล็อก', 'visible' => $cat],
            ['label' => 'เชิญสมาชิก', 'icon' => 'person-plus', 'url' => route('settings.team.index', ['open' => 'inviteForm']), 'kw' => 'เพิ่มคน ทีมงาน เซลส์ อีเมล', 'visible' => $team],
            ['label' => 'เพิ่มพื้นที่ทำงาน', 'icon' => 'layers', 'url' => route('settings.workspaces.index', ['open' => 'spaceForm']), 'kw' => 'ทีมใหม่ workspace', 'visible' => $set],
            ['label' => 'ทดสอบส่งอีเมล', 'icon' => 'envelope-check', 'url' => route('settings.mail'), 'kw' => 'smtp', 'visible' => $set],
            ['label' => 'สำรองข้อมูล', 'icon' => 'database-down', 'url' => route('settings.backup'), 'kw' => 'backup', 'visible' => $set],
            ['label' => 'เปลี่ยนสีของระบบ', 'icon' => 'palette', 'url' => route('settings.appearance'), 'kw' => 'ธีม หน้าตา', 'visible' => $set],
            ['label' => 'เปลี่ยนรหัสผ่าน', 'icon' => 'key', 'url' => route('account').'#password', 'kw' => 'พาสเวิร์ด'],
        ], fn ($a) => $a['visible'] ?? true));
    }

    public static function client(?User $user): array
    {
        $t = static::trail($user);

        return [
            'app' => Ui::key(), 'color' => app(Theme::class)->primaryHex(),
            'links' => static::flat($user), 'actions' => static::actions($user),
            'find' => $user ? route('search') : null,
            'here' => $t ? ['label' => $t['label'] ?? $t['group'], 'icon' => $t['icon'], 'group' => $t['group'], 'url' => $t['url'] ?? $t['group_url']] : null,
        ];
    }

    /** ช่องของเมนูล่างบนมือถือ 2 หรือ 4 ช่อง (ช่องกลางเป็นปุ่ม "เมนู" เสมอ) */
    public static function bottom(?User $user): array
    {
        $items = collect(static::items($user))->keyBy('key');
        $items->put('notices', ['key' => 'notices', 'label' => 'แจ้งเตือน', 'icon' => 'bell', 'url' => route('notices.index'), 'active' => request()->routeIs('notices.*')]);
        $items->put('account', ['key' => 'account', 'label' => 'บัญชี', 'icon' => 'person-circle', 'url' => route('account'), 'active' => request()->routeIs('account')]);

        return collect(['home', $items->has('leads') ? 'leads' : ($items->has('catalog') ? 'catalog' : 'guide'), $items->has('tasks') ? 'tasks' : 'notices', $items->has('deals') ? 'deals' : ($items->has('settings') ? 'settings' : 'account')])->map(fn ($k) => $items->get($k))->filter()->values()->all();
    }

    protected static function definition(User $u): array
    {
        $on = app(WorkspaceContext::class)->current() !== null;

        return [
            ['key' => 'home', 'label' => 'หน้าหลัก', 'icon' => 'house-door', 'tile' => 'primary', 'route' => 'home'],
            ['key' => 'leads', 'label' => 'ลีด', 'icon' => 'building', 'tile' => 'blue', 'children' => [
                ['label' => 'ทะเบียนลีด', 'icon' => 'building', 'route' => 'leads.index', 'active' => ['leads.index', 'leads.create', 'leads.show', 'leads.edit', 'leads.merge', 'sources.*'], 'visible' => $on && $u->can(Permissions::LEADS)],
                ['label' => 'คำขอจากหน้าเว็บ', 'icon' => 'globe2', 'route' => 'web.index', 'visible' => $on && $u->can(Permissions::LEADS), 'badge' => fn () => WebInquiry::here()->seenBy($u)->waiting()->count()],
                ['label' => 'ยังไม่พร้อมโทร', 'icon' => 'pencil-square', 'route' => 'leads.prep', 'visible' => $on && $u->can(Permissions::LEADS)],
                ['label' => 'รายชื่อห้ามติดต่อ', 'icon' => 'slash-circle', 'route' => 'dnc.index', 'visible' => $on && $u->can(Permissions::LEADS)],
                ['label' => 'นำเข้า Excel', 'icon' => 'file-earmark-arrow-up', 'route' => 'leads.import', 'visible' => $on && $u->can(Permissions::MANAGE)],
            ]],
            ['key' => 'contact', 'label' => 'ติดต่อ', 'icon' => 'telephone', 'tile' => 'green', 'children' => [
                ['label' => 'บันทึกการโทร', 'icon' => 'telephone', 'route' => 'calls.index', 'active' => ['calls.index', 'calls.pick', 'calls.create', 'calls.edit'], 'visible' => $on && $u->can(Permissions::LEADS)],
                ['label' => 'อีเมล', 'icon' => 'envelope', 'route' => 'emails.index', 'visible' => $on && $u->can(Permissions::LEADS)],
                ['label' => 'ผลการนำเสนอ', 'icon' => 'emoji-smile', 'route' => 'calls.pitch', 'visible' => $on && $u->can(Permissions::LEADS)],
            ]],
            ['key' => 'deals', 'label' => 'ดีล', 'icon' => 'briefcase', 'tile' => 'purple', 'children' => [
                ['label' => 'ดีลทั้งหมด', 'icon' => 'briefcase', 'route' => 'deals.index', 'active' => ['deals.*'], 'visible' => $on && $u->can(Permissions::LEADS)],
                ['label' => 'คำแนะนำ AI', 'icon' => 'stars', 'route' => 'ai.index', 'visible' => $on && $u->can(Permissions::LEADS)],
            ]],
            ['key' => 'tasks', 'label' => 'ปฏิทิน', 'icon' => 'calendar3', 'tile' => 'pink', 'route' => 'tasks.index', 'visible' => $on, 'badge' => fn () => Activity::here()->alive()->open()->where('assignee_id', $u->id)->where('starts_at', '<', today()->addDay())->count()],
            ['key' => 'catalog', 'label' => 'แคตตาล็อก', 'icon' => 'box-seam', 'tile' => 'amber', 'children' => [
                ['label' => 'สินค้าและบริการ', 'icon' => 'box-seam', 'route' => 'catalog.index', 'active' => ['catalog.index', 'catalog.web'], 'visible' => $on],
                ['label' => 'บริษัทเจ้าของ', 'icon' => 'shop', 'route' => 'catalog.vendors', 'visible' => $on],
            ]],
            ['key' => 'playbook', 'label' => 'คู่มือขาย', 'icon' => 'journal-bookmark', 'tile' => 'teal', 'route' => 'playbook.index', 'visible' => $on],
            ['key' => 'reports', 'label' => 'รายงาน', 'icon' => 'bar-chart', 'tile' => 'purple', 'route' => 'reports.index', 'visible' => $on && $u->can(Permissions::LEADS)],
            ['key' => 'guide', 'label' => 'วิธีใช้', 'icon' => 'question-circle', 'tile' => 'blue', 'route' => 'guide.index'],
        ];
    }

    protected static function decorate(array $c): array
    {
        $r = $c['route'];
        $b = $c['badge'] ?? 0;

        return ['url' => route($r, $c['params'] ?? []), 'badge' => $b instanceof \Closure ? (int) rescue($b, 0, false) : (int) $b,
            'active' => request()->routeIs(...($c['active'] ?? [str_ends_with($r, '.index') ? substr($r, 0, -6).'.*' : $r]))] + $c;
    }
}
