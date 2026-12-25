<?php

namespace App\Support\Notify;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/** ส่วนที่ LINE กับ Telegram ใช้ร่วมกัน กุญแจเก็บแบบเข้ารหัส ไม่แสดงกลับบนหน้าจอและไม่ลงบันทึก */
abstract class Channel
{
    /** @return array{ok: bool, retry: bool, gone: bool, error: ?string} */
    abstract public static function send(string $to, string $text, string $key): array;

    public static function secret(string $name): ?string
    {
        $v = setting($name);

        return $v === null ? null : rescue(fn () => Crypt::decryptString($v), null, false);
    }

    protected static function http(): PendingRequest
    {
        return Http::connectTimeout(4)->timeout(9)->acceptJson()->withoutRedirecting();
    }

    protected static function result(bool $ok, ?string $error = null, bool $retry = false, bool $gone = false): array
    {
        return ['ok' => $ok, 'retry' => $retry, 'gone' => $gone, 'error' => $error];
    }

    /** เรียก API ต่ออินเทอร์เน็ตไม่ได้คืน null */
    protected static function call(\Closure $do): ?Response
    {
        try {
            return $do(static::http());
        } catch (ConnectionException) {
            return null;
        }
    }
}
