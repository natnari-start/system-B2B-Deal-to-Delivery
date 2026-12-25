<?php

namespace App\Support\Ui;

use DateTimeInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * ตัวช่วยของหน้าจอ v5: ตอบกลับหลังทำรายการ อ่านตัวกรองจาก URL จัดรูปแบบเงินและวันที่ พ.ศ.
 * ใช้คู่กับ components x-ui.* และ public/js/ui-laravel.js
 */
class Ui
{
    private const MONTHS = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];

    private const MONTHS_FULL = ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];

    private const HUES = ['#1F6FEB', '#0f766e', '#7c3aed', '#db2777', '#b45309', '#15803d', '#475569'];

    /* ---------------- ตอบกลับหลังทำรายการ ---------------- */

    /**
     * สำเร็จ: ปุ่ม data-ux-post / ทำหลายรายการ ได้ JSON ฟอร์มปกติและฟอร์มใน modal ได้ redirect + flash
     * $undo = URL (POST) ที่คืนรายการกลับ ใส่แล้วแถบแจ้งผลมีปุ่ม "เลิกทำ"
     */
    public static function done(string $message, ?string $undo = null, ?string $to = null): JsonResponse|RedirectResponse
    {
        if (request()->expectsJson() && ! request()->headers->has('X-SB-Modal')) {
            return response()->json(['ok' => true, 'message' => $message, 'undo' => $undo, 'redirect' => $to]);
        }

        $back = ($to ? redirect($to) : back())->with('success', $message);

        return $undo ? $back->with('undo', ['url' => $undo]) : $back;
    }

    /** ไม่สำเร็จด้วยเหตุผลที่ผู้ใช้แก้ได้ ข้อความต้องบอกวิธีแก้ */
    public static function fail(string $message): JsonResponse|RedirectResponse
    {
        if (request()->expectsJson() && ! request()->headers->has('X-SB-Modal')) {
            return response()->json(['ok' => false, 'message' => $message]);
        }

        return back()->withInput()->with('error', $message);
    }

    /* ---------------- ตัวกรองจาก URL ---------------- */

    /** ค่าจาก query string เป็นข้อความเสมอ (ส่งมาเป็น array ได้ค่าว่าง หน้าไม่พัง) */
    public static function q(string $name): string
    {
        $v = request()->query($name);

        return is_scalar($v) ? trim((string) $v) : '';
    }

    /** คำค้นสำหรับ LIKE เครื่องหมาย % และ _ ที่ผู้ใช้พิมพ์ถือเป็นตัวอักษรธรรมดา */
    public static function like(string $q): string
    {
        return '%'.addcslashes($q, '%_\\').'%';
    }

    /** เรียงตามหัวตารางที่กด รับเฉพาะคอลัมน์ที่อนุญาต ['ชื่อใน URL' => 'คอลัมน์จริง'] */
    public static function sort($query, array $allow, string $default = 'id', string $dir = 'desc')
    {
        $key = self::q('sort');

        return isset($allow[$key])
            ? $query->orderBy($allow[$key], self::q('dir') === 'desc' ? 'desc' : 'asc')
            : $query->orderBy($default, $dir);
    }

    public static function perPage(array $allow = [10, 20, 50, 100]): int
    {
        $n = (int) self::q('per_page');

        return in_array($n, $allow, true) ? $n : $allow[0];
    }

    /** ลิงก์หน้าเดิมที่เปลี่ยนบางค่า ค่า null = เอาออก และกลับไปหน้า 1 เสมอ */
    public static function url(array $change): string
    {
        return request()->fullUrlWithQuery($change + ['page' => null]);
    }

    /* ---------------- รูปแบบข้อมูล ---------------- */

    public static function baht($n, int $digits = 0): string
    {
        return '฿'.number_format((float) $n, $digits);
    }

    /** short = 25 ธ.ค. 69 / long = 25 ธ.ค. 2569 / full = 25 ธันวาคม 2569 / time = 25 ธ.ค. 69 14:30 */
    public static function date($v, string $kind = 'short'): string
    {
        if (! $v) {
            return '-';
        }
        if (! $v instanceof DateTimeInterface) {
            try {
                $v = new \DateTimeImmutable((string) $v);
            } catch (\Exception) {
                return '-';
            }
        }
        $m = (int) $v->format('n') - 1;
        $y = (int) $v->format('Y') + 543;
        $text = $v->format('j').' '.($kind === 'full' ? self::MONTHS_FULL[$m] : self::MONTHS[$m]).' ';

        return $text.match ($kind) {
            'long', 'full' => (string) $y,
            'time' => substr((string) $y, -2).' '.$v->format('H:i'),
            default => substr((string) $y, -2),
        };
    }

    /* ---------------- ใช้ใน component ---------------- */

    /** ตัวอักษรแทนรูป: ตัดคำนำหน้า แล้วใช้พยัญชนะตัวแรก (ไทยแลนด์ = ท ไม่ใช่ ไ) */
    public static function initial(?string $name): string
    {
        $t = preg_replace('/^(นาย|นางสาว|นาง|น\.ส\.|คุณ|ด\.ช\.|ด\.ญ\.|เด็กชาย|เด็กหญิง|ครู|บริษัท|บจก\.|หจก\.|Mr\.|Mrs\.|Ms\.)\s*/u', '', trim((string) $name));
        $t = preg_replace('/^[เแโใไ]/u', '', (string) $t);

        return mb_substr((string) $t, 0, 1) ?: '-';
    }

    /** สีพื้นของตัวอักษรแทนรูป คนเดิมได้สีเดิมเสมอ */
    public static function hue(?string $name): string
    {
        return self::HUES[crc32((string) $name) % count(self::HUES)];
    }

    /**
     * ตัวเลือกของ dropdown เขียนได้ 2 แบบ: ['a' => 'ชื่อ'] หรือ [['value' => 1, 'label' => 'ชื่อ', 'sub' => '', 'img' => '', 'icon' => '']]
     *
     * @return array<int, array{value: string, label: string, sub: string, img: string, icon: string}>
     */
    public static function opts(iterable $opts): array
    {
        $out = [];
        foreach ($opts as $k => $o) {
            $o = is_array($o) ? $o : ['value' => $k, 'label' => $o];
            $out[] = ['value' => (string) $o['value'], 'label' => (string) $o['label'], 'sub' => (string) ($o['sub'] ?? ''), 'img' => (string) ($o['img'] ?? ''), 'icon' => (string) ($o['icon'] ?? '')];
        }

        return $out;
    }

    /** JSON สำหรับใส่ใน attribute: data-x="{{ Ui::json($v) }}" (ใช้ {{ }} เสมอ ห้าม {!! !!}) */
    public static function json($v): string
    {
        return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /** ชื่อชุดค่าที่จำในเครื่องผู้ใช้ (โหมดมืด มุมมองที่บันทึก ฉบับร่าง) ต่างระบบต้องไม่ปนกัน */
    public static function key(): string
    {
        return 'a'.substr(md5((string) config('app.url').config('app.name')), 0, 8);
    }
}
