<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

/** เงินเก็บเป็นสตางค์จำนวนเต็ม แปลงด้วยข้อความล้วน ไม่ผ่านทศนิยมลอย */
class Money
{
    public const MAX = 10_000_000_000; // 100 ล้านบาทต่อรายการ

    /** "1,234.50" → 123450 / ว่าง → null */
    public static function satang(mixed $baht): ?int
    {
        $s = str_replace([',', ' ', '฿'], '', (string) $baht);
        if ($s === '' || ! preg_match('/^(\d{1,12})(?:\.(\d{1,2})0*)?$/', $s, $m)) {
            return null;
        }

        return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');
    }

    /** อ่านช่องเงินในฟอร์ม ผิดรูปแบบหรือไม่กรอกช่องบังคับ แจ้งใต้ช่องนั้น */
    public static function field(mixed $raw, string $field, string $label, bool $req = true, int $min = 1): ?int
    {
        $n = self::satang($raw);
        if (($raw === null || $raw === '') && ! $req) {
            return null;
        }
        if ($n === null || $n < $min || $n > self::MAX) {
            throw ValidationException::withMessages([$field => $raw === null || $raw === '' ? 'กรุณากรอก'.$label : $label.'ไม่ถูกต้อง']);
        }

        return $n;
    }

    /** 123450 → "1234.50" (ค่าในช่องกรอก) */
    public static function input(?int $satang): ?string
    {
        return $satang === null ? null : intdiv($satang, 100).($satang % 100 ? '.'.str_pad((string) ($satang % 100), 2, '0', STR_PAD_LEFT) : '');
    }

    /** 123450 → "฿1,234.50" / จำนวนเต็มบาทไม่แสดงทศนิยม */
    public static function show(?int $satang): string
    {
        if ($satang !== null && $satang < 0) {
            return '-'.self::show(-$satang);
        }

        return $satang === null ? '-' : '฿'.number_format(intdiv($satang, 100)).($satang % 100 ? '.'.str_pad((string) ($satang % 100), 2, '0', STR_PAD_LEFT) : '');
    }
}
