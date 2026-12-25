<?php

namespace App\Services;

/**
 * ธีมสีของระบบ (Super App UI) เลือกได้จากหน้าตั้งค่า ไม่ต้องแก้ไฟล์ CSS
 *
 * ผู้ดูแลเลือกสีเดียว ระบบแตกเป็นทั้งชุดให้: primary, 600, 700, 50, 100, 200, rgb และสีไล่ของโลโก้/ไอคอน
 * แล้วเขียนทับตัวแปร --sb-* ใน <style id="theme-vars"> ต่อท้าย app.css
 * ตัวแปรเก่า --brand-* ของหน้าจอเดิมผูกกับ --sb-* ไว้ใน app.css แล้ว จึงเปลี่ยนตามกันทั้งระบบ
 *
 * สีสถานะ (เขียว = สำเร็จ · อำพัน = ค้าง · แดง = ผิดพลาด) ไม่เปลี่ยนตามธีม เพราะเป็นความหมาย
 *
 * ค่าที่มาจากหน้าตั้งค่าไม่ถูกพิมพ์ลง CSS ตรง ๆ ทุกตัวผ่านการตรวจรูปแบบ #rrggbb แล้วคำนวณใหม่
 */
class Theme
{
    /** ชุดสีสำเร็จรูป: [ชื่อ, คำอธิบาย, สีหลัก] */
    public const PRESETS = [
        'navy' => ['label' => 'น้ำเงินกรมท่า', 'note' => 'สุขุม เรียบร้อย',        'hex' => '#17427C'],
        'orange' => ['label' => 'ส้ม',          'note' => 'สดใส อบอุ่น',      'hex' => '#F26522'],
        'ocean' => ['label' => 'น้ำเงินสด',     'note' => 'สีตั้งต้นของระบบ',           'hex' => '#1F6FEB'],
        'steel' => ['label' => 'น้ำเงินเหล็ก',  'note' => 'สุขุม เป็นทางการ',          'hex' => '#2F5C94'],
        'indigo' => ['label' => 'คราม',         'note' => 'ม่วงอมน้ำเงิน',           'hex' => '#4F46E5'],
        'violet' => ['label' => 'ม่วง',          'note' => 'งานศิลปะ สร้างสรรค์',      'hex' => '#7C3AED'],
        'pink' => ['label' => 'ชมพู',          'note' => 'สดใส เป็นกันเอง',    'hex' => '#DB2777'],
        'crimson' => ['label' => 'แดง',          'note' => 'แดงเข้ม',                'hex' => '#C8102E'],
        'teal' => ['label' => 'เขียวน้ำทะเล',  'note' => 'สะอาด สุขภาพ',            'hex' => '#0D9488'],
        'forest' => ['label' => 'เขียว',         'note' => 'ธรรมชาติ',            'hex' => '#15803D'],
        'amber' => ['label' => 'ทอง',          'note' => 'อบอุ่น เป็นทางการ',          'hex' => '#B7791F'],
        'brown' => ['label' => 'น้ำตาล',        'note' => 'งานไม้ งานฝีมือ',    'hex' => '#8B5A2B'],
    ];

    public const DEFAULT = 'ocean';

    /** ธีมที่ตั้งไว้ในหน้าตั้งค่า */
    public function current(): array
    {
        return $this->resolve(
            (string) $this->setting('ui.theme', self::DEFAULT),
            (string) $this->setting('ui.theme_color', ''),
        );
    }

    /**
     * แปลงค่าที่เลือกเป็นธีมที่ใช้ได้จริง ใช้ทั้งกับค่าที่บันทึกแล้วและตอนพรีวิว (สองทางผ่านตัวเดียวกัน)
     * ชื่อธีมหรือรหัสสีผิดรูปแบบ กลับไปธีมตั้งต้นเสมอ
     */
    public function resolve(string $key, string $color = '', string $unused = ''): array
    {
        if ($key === 'custom' && $this->isHex($color)) {
            $theme = ['key' => 'custom', 'label' => 'เลือกสีเอง', 'hex' => strtoupper($color)];
        } else {
            $key = array_key_exists($key, self::PRESETS) ? $key : self::DEFAULT;
            $theme = ['key' => $key] + self::PRESETS[$key];
        }

        // ปุ่มสีหลักใช้ตัวหนังสือขาวเสมอ สีอ่อนเกินจะถูกกดให้เข้มขึ้นจนอ่านออก (คอนทราสต์ 4.5:1)
        $theme['hex'] = $this->readableOnWhite($theme['hex']);

        return $theme;
    }

    /** ตัวแปร CSS ทั้งชุดของธีมหนึ่ง */
    public function tokens(array $theme): array
    {
        $hex = $theme['hex'];
        [$r, $g, $b] = $this->rgb($hex);

        return [
            '--sb-primary' => $hex,
            '--sb-primary-btn' => $hex, // พื้นปุ่มและแท็บที่เลือกอยู่ ผ่าน readableOnWhite() แล้วจึงใช้สีเดียวกันได้
            '--sb-primary-600' => $this->mix($hex, '#000000', 0.10),
            '--sb-primary-700' => $this->mix($hex, '#000000', 0.27),
            '--sb-primary-50' => $this->mix($hex, '#FFFFFF', 0.93),
            '--sb-primary-100' => $this->mix($hex, '#FFFFFF', 0.86),
            '--sb-primary-200' => $this->mix($hex, '#FFFFFF', 0.72),
            '--sb-primary-rgb' => "$r, $g, $b",
            '--sb-grad-from' => $this->mix($this->shiftHue($hex, 12), '#FFFFFF', 0.22),
            '--sb-grad-to' => $this->mix($hex, '#000000', 0.04),
            '--bs-primary-rgb' => "$r, $g, $b",
        ];
    }

    /** แท็ก <style> ต่อท้าย app.css ใน <head> (ใส่ทุกครั้ง ค่าตั้งต้นใน CSS กับธีมจึงไม่มีทางเพี้ยนกัน) */
    public function styleTag(): string
    {
        return '<style id="theme-vars">'.$this->css($this->current()).'</style>';
    }

    public function css(array $theme): string
    {
        return ':root{'.collect($this->tokens($theme))->map(fn ($v, $k) => $k.':'.$v)->implode(';').'}';
    }

    /** สีหลักปัจจุบันแบบ #RRGGBB (theme-color ของมือถือ, manifest) */
    public function primaryHex(): string
    {
        return $this->current()['hex'];
    }

    /** สีหลักของชุดสำเร็จรูป ใช้วาดตัวอย่างในหน้าตั้งค่า */
    public function swatch(string $key): array
    {
        $t = $this->tokens($this->resolve($key));

        return ['primary' => $t['--sb-primary'], 'soft' => $t['--sb-primary-50'], 'from' => $t['--sb-grad-from'], 'to' => $t['--sb-grad-to']];
    }

    /* ====================================================================== */

    private function setting(string $key, string $default): string
    {
        return (string) rescue(fn () => app(SettingService::class)->get($key, $default) ?? $default, $default, false);
    }

    public function isHex(string $hex): bool
    {
        return (bool) preg_match('/^#[0-9a-f]{6}$/i', trim($hex));
    }

    /** "#1f6feb" → [31, 111, 235] */
    private function rgb(string $hex): array
    {
        return array_map('hexdec', str_split(ltrim($hex, '#'), 2));
    }

    private function hex(array $rgb): string
    {
        return sprintf('#%02X%02X%02X', ...array_map(fn ($v) => (int) round(max(0, min(255, $v))), $rgb));
    }

    /** ผสมสี a กับ b ตามสัดส่วน t (0 = a ล้วน, 1 = b ล้วน) */
    private function mix(string $a, string $b, float $t): string
    {
        $x = $this->rgb($a);
        $y = $this->rgb($b);

        return $this->hex([0, 1, 2] === [0, 1, 2] ? [
            $x[0] + ($y[0] - $x[0]) * $t,
            $x[1] + ($y[1] - $x[1]) * $t,
            $x[2] + ($y[2] - $x[2]) * $t,
        ] : []);
    }

    /** หมุนเฉดสีเล็กน้อย ใช้ทำปลายสีไล่ให้มีมิติ (ส้มเป็นส้มอมเหลือง น้ำเงินเป็นฟ้า) */
    private function shiftHue(string $hex, float $deg): string
    {
        [$r, $g, $b] = array_map(fn ($v) => $v / 255, $this->rgb($hex));
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;
        $d = $max - $min;

        if ($d == 0) {
            return $hex;
        }

        $s = $d / (1 - abs(2 * $l - 1));
        $h = match ($max) {
            $r => 60 * fmod(($g - $b) / $d, 6),
            $g => 60 * (($b - $r) / $d + 2),
            default => 60 * (($r - $g) / $d + 4),
        };
        $h = fmod($h + $deg + 360, 360);

        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $l - $c / 2;

        [$r1, $g1, $b1] = match (true) {
            $h < 60 => [$c, $x, 0],
            $h < 120 => [$x, $c, 0],
            $h < 180 => [0, $c, $x],
            $h < 240 => [0, $x, $c],
            $h < 300 => [$x, 0, $c],
            default => [$c, 0, $x],
        };

        return $this->hex([($r1 + $m) * 255, ($g1 + $m) * 255, ($b1 + $m) * 255]);
    }

    private function readableOnWhite(string $hex): string
    {
        $hex = strtoupper($hex);
        $guard = 0;

        while ($this->contrastWithWhite($hex) < 4.5 && $guard++ < 30) {
            $hex = $this->mix($hex, '#000000', 0.05);
        }

        return $hex;
    }

    private function contrastWithWhite(string $hex): float
    {
        [$r, $g, $b] = array_map(function ($v) {
            $v /= 255;

            return $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, $this->rgb($hex));

        return 1.05 / (0.2126 * $r + 0.7152 * $g + 0.0722 * $b + 0.05);
    }
}
