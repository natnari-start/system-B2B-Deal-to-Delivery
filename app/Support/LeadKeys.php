<?php

namespace App\Support;

/** ค่าที่ใช้เทียบว่าลีดซ้ำ เขียนต่างกันแต่เป็นรายเดียวกันต้องได้ค่าเดียวกัน */
class LeadKeys
{
    /** อีเมลฟรีและเว็บรวม โดเมนตรงกันไม่ได้แปลว่าเป็นบริษัทเดียวกัน */
    private const SHARED = ['facebook.com', 'fb.com', 'line.me', 'lin.ee', 'instagram.com', 'linktr.ee', 'google.com', 'shopee.co.th', 'lazada.co.th', 'tiktok.com', 'youtube.com', 'linkedin.com', 'x.com', 'twitter.com', 'sites.google.com'];

    public static function company(?string $s): string
    {
        $t = mb_strtolower((string) $s);
        $t = preg_replace('/(\(|\s|^)(มหาชน|public)(\)|\s|$)/u', ' ', $t);
        $t = preg_replace('/^\s*(บริษัท|บมจ|บจก|บจ|หจก|หสน|ห้างหุ้นส่วนจำกัด|ห้างหุ้นส่วนสามัญ|ห้างหุ้นส่วน|ร้าน)[.\s]*/u', '', $t);
        $t = preg_replace('/\b(co|company|ltd|limited|inc|corp|corporation|plc|pcl|llc)\b\.?/u', ' ', $t);
        $t = preg_replace('/จำกัด/u', ' ', $t);
        $t = preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '', $t);

        // ชื่อที่ตัดแล้วไม่เหลืออะไร ใช้ชื่อเต็มแทน ไม่งั้นทุกรายจะซ้ำกันหมด
        return mb_substr($t !== '' ? $t : preg_replace('/\s+/u', '', mb_strtolower((string) $s)), 0, 160);
    }

    /** เบอร์ไทยเป็น 0xxxxxxxxx ตัดเบอร์ต่อออก สั้นกว่า 8 หลักไม่ใช้เทียบ */
    public static function phone(?string $s): ?string
    {
        $s = preg_split('/(ต่อ|ext\.?|#|,|\/)/iu', (string) $s)[0];
        $d = preg_replace('/\D/', '', $s);
        if (str_starts_with($d, '66') && strlen($d) >= 10) {
            $d = '0'.ltrim(substr($d, 2), '0');
        }

        return strlen($d) >= 8 ? substr($d, 0, 20) : null;
    }

    /** โดเมนของอีเมลองค์กร อีเมลฟรีได้ null */
    public static function mailDomain(?string $email): ?string
    {
        $d = self::domain(substr(strrchr((string) $email, '@') ?: '', 1));

        return $d === null || preg_match('/^(gmail|googlemail|hotmail|outlook|live|msn|yahoo|ymail|icloud|me|mac|aol|proton|protonmail|gmx|zoho|qq|163|naver)\./', $d) ? null : $d;
    }

    public static function domain(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }
        $h = parse_url(preg_match('#^https?://#i', $url) ? $url : 'http://'.$url, PHP_URL_HOST);
        $h = preg_replace('/^www\d?\./', '', mb_strtolower((string) $h));

        return $h !== '' && str_contains($h, '.') && ! in_array($h, self::SHARED, true) ? mb_substr($h, 0, 120) : null;
    }
}
