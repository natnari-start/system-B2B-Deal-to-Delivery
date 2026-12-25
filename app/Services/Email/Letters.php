<?php

namespace App\Services\Email;

use App\Mail\Letter;
use App\Models\Invitation;
use App\Models\User;

/** ข้อความของจดหมายทุกฉบับ */
class Letters
{
    public static function invite(Invitation $i, string $link): ?string
    {
        $org = setting('org.name', config('dealone.name'));

        return Postman::send($i->email, new Letter('คำเชิญเข้าทีม '.$i->workspace->name, [
            ($i->inviter?->name ?? $org).' เชิญคุณเข้าพื้นที่ทำงาน '.$i->workspace->name.' ในบทบาท '.$i->role->label,
            'ลิงก์ใช้ได้ถึง '.\App\Support\Ui\Ui::date($i->expires_at, 'time').' น. และใช้ได้ครั้งเดียว',
        ], 'รับคำเชิญ', $link, 'ถ้าไม่รู้จักผู้ส่ง ไม่ต้องทำอะไร คำเชิญจะหมดอายุเอง'));
    }

    public static function reset(User $u, string $token): ?string
    {
        return Postman::send($u->email, new Letter('ตั้งรหัสผ่านใหม่', [
            'มีคนขอตั้งรหัสผ่านใหม่ของบัญชี '.$u->email, 'ลิงก์ใช้ได้ '.config('auth.passwords.users.expire').' นาที และใช้ได้ครั้งเดียว',
        ], 'ตั้งรหัสผ่านใหม่', self::resetLink($u, $token), 'ถ้าคุณไม่ได้ขอ ไม่ต้องทำอะไร รหัสผ่านเดิมยังใช้ได้'));
    }

    public static function resetLink(User $u, string $token): string
    {
        return route('password.reset', ['token' => $token, 'email' => $u->email]);
    }

    public static function test(string $to): ?string
    {
        return Postman::send($to, new Letter('ทดสอบอีเมลจากระบบ', ['ถ้าอ่านข้อความนี้ได้ แปลว่าระบบส่งคำเชิญและลิงก์ตั้งรหัสผ่านได้แล้ว', 'ถ้าอยู่ในกล่องขยะ ให้ตั้ง SPF และ DKIM ของโดเมนตามที่ผู้ให้บริการอีเมลบอก']));
    }
}
