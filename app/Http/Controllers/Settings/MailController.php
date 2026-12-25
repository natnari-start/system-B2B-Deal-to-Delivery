<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\Audit;
use App\Services\Email\Letters;
use App\Services\Email\Postman;
use App\Services\SettingService;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MailController extends Controller
{
    public function __construct(private SettingService $settings, private Audit $audit) {}

    public function edit(): View
    {
        return view('settings.mail', ['on' => Postman::on(), 'has' => setting('mail.pass') !== null]);
    }

    public function update(Request $request)
    {
        $d = $request->validate([
            'host' => ['required', 'string', 'max:190', 'regex:/^[A-Za-z0-9.\-]+$/'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'enc' => ['required', Rule::in(array_keys(Postman::ENC))],
            'user' => ['nullable', 'string', 'max:190'],
            'pass' => ['nullable', 'string', 'max:300'],
            'from' => ['required', 'email', 'max:120'],
            'name' => ['nullable', 'string', 'max:120'],
        ], ['host.regex' => 'ใส่ชื่อเซิร์ฟเวอร์อย่างเดียว เช่น smtp.gmail.com'], ['host' => 'Host', 'port' => 'พอร์ต', 'enc' => 'การเข้ารหัส', 'user' => 'ชื่อผู้ใช้', 'pass' => 'รหัสผ่าน', 'from' => 'อีเมลผู้ส่ง', 'name' => 'ชื่อผู้ส่ง']);
        // รหัสเดิมต้องไม่ถูกส่งไปเซิร์ฟเวอร์อื่น เปลี่ยนที่ปลายทางแล้วต้องใส่รหัสใหม่
        $moved = setting('mail.host') !== $d['host'] || (string) setting('mail.user') !== (string) ($d['user'] ?? '');
        if ($moved && setting('mail.pass') !== null && empty($d['pass']) && ! empty($d['user'])) {
            throw ValidationException::withMessages(['pass' => 'เปลี่ยน Host หรือชื่อผู้ใช้แล้ว ใส่รหัสผ่านอีกครั้ง']);
        }
        $v = [];
        foreach (['host', 'port', 'enc', 'user', 'from', 'name'] as $k) {
            $v['mail.'.$k] = $d[$k] ?? null;
        }
        $changes = $this->settings->setMany($v);
        $pass = empty($d['user']) ? null : (empty($d['pass']) ? false : Crypt::encryptString($d['pass']));
        if ($pass !== false && $this->settings->setMany(['mail.pass' => $pass])) {
            $changes['mail.pass'] = ['old' => null, 'new' => $pass ? 'ใส่รหัสใหม่' : 'ลบรหัส']; // ไม่ลงค่ารหัสในบันทึก
        }
        if ($changes) {
            $this->audit->log('setting.mail', 'แก้อีเมลของระบบ', $changes);
        }

        return Ui::done('บันทึกแล้ว กดส่งทดสอบเพื่อดูว่าใช้ได้จริง');
    }

    /** ส่งถึงตัวเองเท่านั้น */
    public function test(Request $request)
    {
        $error = Letters::test($request->user()->email);

        return $error ? Ui::fail($error) : Ui::done('ส่งไปที่ '.$request->user()->email.' แล้ว ดูในกล่องจดหมาย');
    }

    public function off()
    {
        $this->settings->setMany(array_fill_keys(['mail.host', 'mail.port', 'mail.enc', 'mail.user', 'mail.pass', 'mail.from', 'mail.name'], null));
        $this->audit->log('setting.mail', 'เลิกใช้อีเมลของระบบ');

        return Ui::done('เลิกใช้แล้ว คำเชิญยังคัดลอกลิงก์ไปส่งเองได้');
    }
}
