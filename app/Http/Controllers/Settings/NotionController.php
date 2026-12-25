<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\Audit;
use App\Services\Playbook\Notion;
use App\Services\Playbook\PlaybookFailed;
use App\Services\SettingService;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

/** รหัสเชื่อมต่อ Notion ใช้อ่านคู่มือขายอย่างเดียว เก็บแบบเข้ารหัส ไม่แสดงซ้ำ */
class NotionController extends Controller
{
    public function __construct(private SettingService $settings, private Audit $audit) {}

    public function edit()
    {
        return view('settings.notion', ['on' => Notion::on(), 'name' => setting('notion.name')]);
    }

    public function update(Request $request, Notion $notion)
    {
        $t = trim($request->validate(['token' => ['required', 'string', 'max:200', 'regex:/^\s*[A-Za-z0-9_\-]+\s*$/']], ['token.regex' => 'รหัสมีได้เฉพาะตัวอักษรอังกฤษ ตัวเลข และขีด'], ['token' => 'รหัสเชื่อมต่อ'])['token']);
        try {
            $name = $notion->check($t);
        } catch (PlaybookFailed $e) {
            return Ui::fail($e->getMessage());
        }
        $this->settings->setMany(['notion.token' => Crypt::encryptString($t), 'notion.name' => mb_substr($name, 0, 120)]);
        $this->audit->log('setting.notion', 'เชื่อมกับ Notion ชื่อ '.$name);

        return Ui::done('เชื่อมกับ Notion แล้ว ไปนำเข้าที่เมนูคู่มือขายได้เลย');
    }

    public function off()
    {
        $this->settings->setMany(['notion.token' => null, 'notion.name' => null]);
        $this->audit->log('setting.notion', 'เลิกเชื่อมกับ Notion');

        return Ui::done('เลิกเชื่อมแล้ว คู่มือที่นำเข้ามายังใช้ได้ตามเดิม');
    }
}
