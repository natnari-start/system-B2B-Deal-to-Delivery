<?php

namespace App\Services\Email;

use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/** ส่งอีเมลผ่าน SMTP ที่ตั้งในหน้าตั้งค่า รหัสผ่านเก็บแบบเข้ารหัส ไม่แสดงกลับบนหน้าจอ */
class Postman
{
    public const ENC = ['tls' => 'TLS (พอร์ต 587)', 'ssl' => 'SSL (พอร์ต 465)', 'none' => 'ไม่เข้ารหัส'];

    public static function on(): bool
    {
        return setting('mail.host') !== null && setting('mail.from') !== null;
    }

    /** @return ?string null = ส่งแล้ว ไม่งั้นเป็นข้อความบอกวิธีแก้ */
    public static function send(string $to, Mailable $letter): ?string
    {
        if (! self::on()) {
            return 'ยังไม่ได้ตั้งอีเมลของระบบ';
        }
        self::apply();
        try {
            Mail::mailer('smtp')->to($to)->send($letter);

            return null;
        } catch (TransportExceptionInterface $e) {
            logger()->warning('ส่งอีเมลไม่สำเร็จ', ['code' => $e->getCode(), 'host' => setting('mail.host')]);

            return self::explain($e);
        } catch (\Throwable $e) {
            report($e);

            return 'ส่งอีเมลไม่สำเร็จ ดูรายละเอียดใน storage/logs/laravel.log';
        }
    }

    private static function apply(): void
    {
        $enc = setting('mail.enc', 'tls');
        config([
            'mail.mailers.smtp' => [
                'transport' => 'smtp', 'scheme' => $enc === 'ssl' ? 'smtps' : 'smtp', 'host' => setting('mail.host'), 'port' => (int) setting('mail.port', '587'),
                'username' => setting('mail.user'), 'password' => ($p = setting('mail.pass')) === null ? null : rescue(fn () => Crypt::decryptString($p), null, false),
                'timeout' => 10, 'require_tls' => $enc === 'tls', 'auto_tls' => $enc !== 'none',
                'local_domain' => parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost',
            ],
            'mail.from' => ['address' => setting('mail.from'), 'name' => setting('mail.name') ?? setting('org.name', config('dealone.name'))],
        ]);
        Mail::purge('smtp');
    }

    /** ข้อความดิบของเซิร์ฟเวอร์อาจมีชื่อบัญชี จึงแปลเป็นวิธีแก้แทน */
    public static function explain(\Throwable $e): string
    {
        $m = strtolower($e->getMessage());

        return match (true) {
            str_contains($m, 'authenticat') || in_array($e->getCode(), [534, 535], true) => 'ชื่อผู้ใช้หรือรหัสผ่าน SMTP ไม่ถูกต้อง Gmail ต้องใช้รหัสผ่านสำหรับแอป',
            str_contains($m, 'getaddrinfo') || str_contains($m, 'name or service') => 'ไม่พบเซิร์ฟเวอร์ SMTP ตรวจการสะกดของ Host',
            str_contains($m, 'tls') || str_contains($m, 'ssl') || str_contains($m, 'crypto') => 'เข้ารหัสการเชื่อมต่อไม่ได้ ลองเปลี่ยนแบบการเข้ารหัสหรือพอร์ต',
            str_contains($m, 'connection could not be established') || str_contains($m, 'timed out') || str_contains($m, 'timeout') => 'ต่อเซิร์ฟเวอร์ SMTP ไม่ได้ ตรวจ Host กับพอร์ต บางโฮสต์ปิดพอร์ต 587 และ 465 ให้ถามผู้ให้บริการ',
            $e->getCode() >= 500 => 'เซิร์ฟเวอร์ไม่รับอีเมลนี้ ตรวจว่าอีเมลผู้ส่งเป็นบัญชีเดียวกับชื่อผู้ใช้ SMTP',
            default => 'ส่งอีเมลไม่สำเร็จ ลองใหม่อีกครั้ง',
        };
    }
}
