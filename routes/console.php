<?php

use App\Services\Ai\Assistant;
use App\Support\Jobs;
use App\Support\Notify\Notifier;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('dealone:daily', fn () => Jobs::daily())->purpose('งานรายวัน: เก็บกวาดของเก่า');

// ให้ WebCron รู้ว่า cron ของโฮสต์ทำงานอยู่
Schedule::call(fn () => Cache::forever('dealone.scheduler_last', now()->toDateTimeString()))->everyMinute()->name('heartbeat');
// แจ้งเตือนตอนเช้าและส่งข้อความที่รออยู่
Schedule::call(fn () => rescue(fn () => Notifier::tick()))->everyMinute()->name('notify');
// งาน AI ที่ผู้ใช้ปิดหน้าไปก่อนเสร็จ
Schedule::call(fn () => rescue(fn () => Assistant::tick()))->everyMinute()->name('ai')->withoutOverlapping(5);
Schedule::command('dealone:daily')->dailyAt('04:10');
