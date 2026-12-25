<?php

namespace App\Services;

use App\Models\Setting;

/** ค่าตั้งค่าของระบบ อ่านจากฐานข้อมูลครั้งเดียวต่อคำขอ */
class SettingService
{
    private ?array $all = null;

    public function get(string $key, ?string $default = null): ?string
    {
        $v = $this->all()[$key] ?? null;

        return $v === null || $v === '' ? $default : $v;
    }

    /** @return array<string, array{old: ?string, new: ?string}> เฉพาะค่าที่เปลี่ยนจริง */
    public function setMany(array $values): array
    {
        $changes = [];
        foreach ($values as $key => $new) {
            $old = $this->all()[$key] ?? null;
            $new = $new === null ? null : (string) $new;
            if ((string) $old === (string) $new) {
                continue;
            }
            Setting::updateOrCreate(['key' => $key], ['value' => $new]);
            $changes[$key] = ['old' => $old, 'new' => $new];
            $this->all[$key] = $new;
        }

        return $changes;
    }

    public function flush(): void
    {
        $this->all = null;
    }

    private function all(): array
    {
        return $this->all ??= Setting::query()->pluck('value', 'key')->all();
    }
}
