<?php

use App\Services\SettingService;

if (! function_exists('setting')) {
    function setting(string $key, ?string $default = null): ?string
    {
        return app(SettingService::class)->get($key, $default);
    }
}

if (! function_exists('public_file')) {
    /** ลิงก์ไฟล์ที่อัปโหลด อิงโดเมนที่เปิดอยู่จริง ย้ายโดเมนแล้วรูปไม่หาย */
    function public_file(?string $path): ?string
    {
        return $path ? asset('storage/'.$path) : null;
    }
}
