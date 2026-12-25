<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\Audit;
use App\Services\DemoData;
use App\Support\DbBackup;
use App\Support\Ui\Ui;
use App\Support\WebCron;
use Illuminate\View\View;

/** สำรองฐานข้อมูล เฉพาะเจ้าของระบบ (route อยู่หลังสิทธิ์ตั้งค่า) เพราะไฟล์มีข้อมูลทั้งระบบ */
class BackupController extends Controller
{
    public function __construct(private Audit $audit) {}

    public function index(): View
    {
        return view('settings.backup', ['files' => DbBackup::list(), 'cron' => WebCron::realCronAlive(), 'command' => 'php '.base_path('artisan').' schedule:run >> /dev/null 2>&1', 'demo' => DemoData::exists() ? DemoData::count() : null]);
    }

    public function store()
    {
        try {
            $name = DbBackup::create('manual');
        } catch (\Throwable $e) {
            report($e);

            return Ui::fail('สำรองข้อมูลไม่สำเร็จ: '.DbBackup::explain($e));
        }
        $this->audit->log('system.backup', 'สำรองข้อมูล '.$name);

        return Ui::done('สำรองข้อมูลแล้ว');
    }

    /** ลบข้อมูลตัวอย่าง สำรองก่อนเสมอ สำรองไม่ได้ไม่ลบ */
    public function demo(DemoData $demo)
    {
        if (! DemoData::exists()) {
            return Ui::done('ไม่มีข้อมูลตัวอย่างแล้ว');
        }
        try {
            DbBackup::create('manual');
        } catch (\Throwable $e) {
            report($e);

            return Ui::fail('ยังไม่ได้ลบ เพราะสำรองข้อมูลไม่สำเร็จ: '.DbBackup::explain($e));
        }
        $n = DemoData::count();
        $kept = $demo->remove()['kept'];
        $this->audit->log('system.demo', 'ลบข้อมูลตัวอย่าง ลีด '.$n['leads'].' ราย ดีล '.$n['deals'].' ดีล สินค้า '.($n['products'] - $kept).' รายการ');

        return Ui::done('ลบข้อมูลตัวอย่างแล้ว'.($kept ? ' เก็บสินค้าที่ยังใช้อยู่ '.$kept.' รายการ' : ''));
    }

    public function download(string $name)
    {
        $path = DbBackup::path($name) ?? abort(404);
        $this->audit->log('system.backup', 'ดาวน์โหลดไฟล์สำรอง '.$name);

        return response()->download($path, $name, ['Content-Type' => 'application/gzip']);
    }

    public function destroy(string $name)
    {
        $path = DbBackup::path($name) ?? abort(404);
        @unlink($path);
        $this->audit->log('system.backup', 'ลบไฟล์สำรอง '.$name);

        return Ui::done('ลบไฟล์สำรองแล้ว');
    }
}
