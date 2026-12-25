<?php

namespace App\Support;

use App\Models\Setting;
use App\Services\SettingService;

/** ทางเข้าแบบสั้นของค่าตั้งค่า ใช้โดยตัวติดตั้งและตัวอัปเดต */
class Settings
{
    public static function get(string $key, mixed $default = null): mixed
    {
        return app(SettingService::class)->get($key) ?? $default;
    }

    public static function put(array $values): void
    {
        app(SettingService::class)->setMany(array_map(fn ($v) => is_bool($v) ? (int) $v : $v, $values));
    }

    public static function forget(string $key): void
    {
        Setting::whereKey($key)->delete();
        self::flush();
    }

    public static function flush(): void
    {
        app(SettingService::class)->flush();
    }
}
