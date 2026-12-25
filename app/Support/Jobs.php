<?php

namespace App\Support;

use App\Services\Ai\Assistant;
use App\Services\Forget;
use App\Services\WebLeads;
use App\Support\Notify\Notifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** งานรายวัน เรียกจาก cron (schedule:run) หรือจาก WebCron เมื่อโฮสต์ไม่มี cron */
class Jobs
{
    public static function daily(): void
    {
        rescue(fn () => Notifier::sweep());
        rescue(fn () => Assistant::sweep());
        rescue(fn () => WebLeads::sweep());
        rescue(fn () => app(Forget::class)->sweep());
        rescue(fn () => DB::table('password_reset_tokens')->where('created_at', '<', now()->subDay())->delete());
        rescue(function () {
            $disk = Storage::disk('local');
            foreach ($disk->files('imports') as $f) {
                if ($disk->lastModified($f) < now()->subDays(2)->timestamp) {
                    $disk->delete($f);
                }
            }
        });
    }
}
