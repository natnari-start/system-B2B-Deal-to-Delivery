<?php

namespace App\Support;

use App\Services\Ai\Assistant;
use App\Support\Notify\Notifier;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * งานตั้งเวลาแบบผ่านเว็บ สำหรับโฮสต์ที่ไม่มี cron
 * ทำงานหลังส่งหน้าเว็บให้ผู้ใช้แล้ว (terminate) จึงไม่ทำให้หน้าเว็บช้า
 * - ถ้า cron ของโฮสต์ทำงานอยู่ (heartbeat ไม่เกิน 5 นาที) จะไม่ทำอะไร
 * - ทำงานในโปรเซสเดียวกัน ไม่สั่ง php ตัวใหม่ (shared hosting มักปิด proc_open)
 */
class WebCron
{
    public static function realCronAlive(): bool
    {
        $last = Cache::get('dealone.scheduler_last');

        return $last && now()->diffInSeconds(\Illuminate\Support\Carbon::parse($last), true) < 300;
    }

    public static function maybeRun(): void
    {
        // เช็กด้วยเวลาไฟล์ก่อน ไม่แตะฐานข้อมูล ทุกครั้งที่เปิดหน้า
        $stamp = storage_path('framework/webcron');
        if (is_file($stamp) && time() - filemtime($stamp) < 60) {
            return;
        }
        @touch($stamp);
        if (! config('dealone.web_cron') || ! Installer::isInstalled() || Installer::needsUpdate() || static::realCronAlive()) {
            return;
        }
        $lock = Cache::lock('dealone.webcron', 120);
        if (! $lock->get()) {
            return;
        }
        try {
            function_exists('set_time_limit') && @set_time_limit(120); // โฮสต์ที่ปิดฟังก์ชันนี้ PHP 8 จะหยุดทำงานถ้าเรียกตรง ๆ
            Cache::forever('dealone.webcron_last', now()->toDateTimeString());

            // คิวที่ค้าง (ถ้ามี)
            if (Schema::hasTable('jobs') && DB::table('jobs')->exists()) {
                Artisan::call('queue:work', ['--stop-when-empty' => true, '--max-time' => 30, '--tries' => 3]);
            }

            Notifier::tick();
            rescue(fn () => Assistant::tick());

            // งานรายวัน ทำครั้งแรกหลังตี 4 ของแต่ละวัน
            $today = now()->toDateString();
            if (now()->hour >= 4 && Cache::get('dealone.webcron_daily') !== $today) {
                Cache::forever('dealone.webcron_daily', $today);
                Jobs::daily();
            }
        } catch (\Throwable $e) {
            report($e);
        } finally {
            $lock->release();
        }
    }
}
