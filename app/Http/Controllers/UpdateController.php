<?php

namespace App\Http\Controllers;

use App\Services\Audit;
use App\Support\DbBackup;
use App\Support\Installer;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * อัปเดตหลังอัปโหลดไฟล์ชุดใหม่ทับ: เจ้าของระบบกดปุ่มเดียว ระบบสำรองฐานข้อมูล แล้ว migrate
 */
class UpdateController extends Controller
{
    public function index(Request $request)
    {
        if (! Installer::needsUpdate()) {
            return redirect()->route('home');
        }
        $user = $request->user();

        return view('install.update', [
            'from' => Installer::installedVersion(), 'to' => Installer::codeVersion(), 'step' => 0,
            'pending' => Installer::pendingMigrations(), 'user' => $user, 'canUpdate' => $user?->is_active && $user->isOwner(),
            'changes' => Installer::changes(Installer::installedVersion()),
        ]);
    }

    public function run(Request $request)
    {
        abort_unless($request->user()?->is_active && $request->user()->isOwner(), 403, 'เฉพาะเจ้าของระบบเท่านั้นที่อัปเดตระบบได้');
        if (! Installer::needsUpdate()) {
            return redirect()->route('home'); // อีกหน้าจออัปเดตเสร็จไปแล้ว
        }
        function_exists('set_time_limit') && @set_time_limit(300); // โฮสต์ที่ปิดฟังก์ชันนี้ PHP 8 จะหยุดทำงานถ้าเรียกตรง ๆ
        function_exists('ini_set') && @ini_set('memory_limit', '512M');

        // กันอัปเดตซ้อน: กดสองแท็บ หรือเจ้าของสองคนกดพร้อมกัน migrate ต้องรันครั้งเดียว
        try {
            $lock = Installer::acquireUpdateLock();
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['update' => 'ระบบเขียนโฟลเดอร์ storage ไม่ได้ ตั้ง Permissions โฟลเดอร์ storage เป็น 755 แล้วลองใหม่']);
        }
        if ($lock === null) {
            return back()->withErrors(['update' => 'กำลังอัปเดตอยู่จากอีกหน้าจอหนึ่ง รอสักครู่แล้วรีเฟรชหน้านี้']);
        }

        try {
            // ได้ล็อกแล้วอ่านเวอร์ชันใหม่อีกครั้ง เผื่ออีกโปรเซสเพิ่งอัปเดตเสร็จก่อนเราได้ล็อก
            Installer::refresh();
            if (! Installer::needsUpdate()) {
                return redirect()->route('home')->with('success', 'อัปเดตเป็นเวอร์ชัน '.Installer::codeVersion().' แล้ว');
            }

            $from = Installer::installedVersion();
            $backup = null;
            if ($request->boolean('backup', true)) {
                try {
                    $backup = DbBackup::create('before-'.Installer::codeVersion());
                } catch (\Throwable $e) {
                    report($e);

                    // สำรองไม่ผ่าน = ไม่แตะฐานข้อมูล
                    return back()->withErrors(['update' => 'สำรองฐานข้อมูลไม่สำเร็จ จึงยังไม่ได้อัปเดต: '.DbBackup::explain($e)]);
                }
            }

            try {
                Artisan::call('migrate', ['--force' => true]);
            } catch (\Throwable $e) {
                report($e); // รายละเอียดเต็ม (SQL, path) อยู่ใน log เท่านั้น ไม่ส่งขึ้นหน้าเว็บ

                $failed = $this->firstPending();

                return back()->withErrors(['update' => 'อัปเดตไม่สำเร็จ'.($failed ? ' ที่รายการ '.$failed : '')
                    .' ระบบยังเป็นเวอร์ชันเดิม'.($backup ? ' ข้อมูลก่อนอัปเดตสำรองไว้ที่ '.$backup : '')
                    .' กดอัปเดตอีกครั้งได้ ถ้ายังไม่ผ่านให้ส่งไฟล์ storage/logs/laravel.log ให้ผู้ดูแลระบบ']);
            }

            foreach (['view:clear', 'config:clear', 'route:clear'] as $cmd) {
                try {
                    Artisan::call($cmd);
                } catch (\Throwable) {
                }
            }
            if (function_exists('opcache_reset')) {
                @opcache_reset(); // โฮสต์ที่ไม่ตรวจเวลาไฟล์จะยังรันโค้ดชุดเก่า
            }
            Settings::flush();
            rescue(fn () => Installer::removeStaleFiles());
            Installer::writeLock(Installer::codeVersion(), ['previous' => $from]);
            app(Audit::class)->log('system.update', 'อัปเดตระบบจาก '.$from.' เป็น '.Installer::codeVersion().($backup ? ' สำรองข้อมูล '.$backup : ''));

            return redirect()->route('home')->with('success', 'อัปเดตเป็นเวอร์ชัน '.Installer::codeVersion().' แล้ว'.($backup ? ' (สำรองข้อมูลไว้ที่ ตั้งค่า > สำรองข้อมูล)' : ''));
        } finally {
            Installer::releaseUpdateLock($lock);
        }
    }

    /** migration ที่ล้มคือรายการแรกที่ยังค้าง (รันเรียงตามลำดับ) */
    protected function firstPending(): ?string
    {
        try {
            return Installer::pendingMigrations()[0] ?? null;
        } catch (\Throwable) {
            return null;
        }
    }
}
