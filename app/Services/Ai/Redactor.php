<?php

namespace App\Services\Ai;

use App\Models\Contact;

/**
 * แทนชื่อคนด้วยป้าย [P1] และตัดเบอร์ อีเมล เลขบัตรออกก่อนส่งนอกระบบ แล้วใส่ชื่อกลับตอนแสดง
 * เก็บป้ายคู่กับเลขผู้ติดต่อ ไม่เก็บชื่อ ลบผู้ติดต่อแล้วชื่อในผลเก่าหายไปด้วย
 */
class Redactor
{
    private const TITLE = '/^(คุณ|นางสาว|นาง|นาย|ดร\.?|อาจารย์|ผศ\.?|รศ\.?|khun|mr\.?|mrs\.?|ms\.?|dr\.?)\s*/iu';

    /** @var array<string, string> ข้อความ => ป้าย */
    private array $find = [];

    /** @var array<string, array{c: ?int, v: ?string, f: string}> */
    private array $map = [];

    private int $n = 0;

    /** @return string ป้ายของคนนี้ */
    public function person(?string $name, ?Contact $c = null): string
    {
        $forms = self::forms((string) $name);
        if (! $forms) {
            return '';
        }
        if (isset($this->find[$forms['b']])) {
            return $this->find[$forms['b']];
        }
        $tag = 'P'.(++$this->n);
        foreach ($forms as $f => $text) {
            $t = '['.$tag.($f === 'b' ? '' : $f).']';
            $this->find[$text] ??= $t;
            $this->map[trim($t, '[]')] = ['c' => $c?->id, 'v' => $c ? null : $text, 'f' => $f];
        }
        uksort($this->find, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));

        return '['.$tag.']';
    }

    /** b = ชื่อเต็มไม่รวมคำนำหน้า f = ชื่อต้น l = นามสกุล @return array<string, string> */
    private static function forms(string $name): array
    {
        $b = trim((string) preg_replace('/\s+/u', ' ', preg_replace(self::TITLE, '', trim($name))));
        if (mb_strlen($b) < 2) {
            return [];
        }
        $p = explode(' ', $b);
        $out = ['b' => $b];
        if (count($p) > 1) {
            mb_strlen($p[0]) >= 2 && $out['f'] = $p[0];
            mb_strlen(end($p)) >= 3 && $out['l'] = end($p);
        }

        return $out;
    }

    public function clean(?string $s): string
    {
        $s = (string) $s;
        foreach ($this->find as $text => $tag) {
            $x = str_replace('\ ', '\s+', preg_quote($text, '/'));
            // ชื่อสั้นเป็นส่วนหนึ่งของคำอื่นได้ เช่น ดี ใน ดีล แทนเฉพาะเมื่อมีคำนำหน้าหรืออยู่ลำพัง
            $x = mb_strlen($text) < 5 ? '(?<![\p{L}\p{M}])'.$x.'(?![\p{L}\p{M}])|(?:(?<=คุณ)|(?<=คุณ )|(?<=นาย)|(?<=นาง)|(?<=นางสาว)|(?<=ดร\.))'.$x : $x;
            $s = preg_replace('/'.$x.'/iu', $tag, $s) ?? '';
        }
        $s = preg_replace('/[\p{L}\p{N}._%+\-]+@[\p{L}\p{N}.\-]+\.\p{L}{2,}/u', '[อีเมล]', $s) ?? '';
        $s = preg_replace('/(?<![\p{N}])\p{Nd}[\s\-]?\p{Nd}{4}[\s\-]?\p{Nd}{5}[\s\-]?\p{Nd}{2}[\s\-]?\p{Nd}(?!\p{N})/u', '[เลขบัตร]', $s) ?? '';

        return preg_replace('/(?<!\p{N})(?:(?:\+|00)[6๖][6๖][\s.\-]?\(?[0๐]?\)?|[6๖][6๖][\s.\-]|\(?[0๐]\)?)[\s.\-]?[1-9๑-๙]\)?(?:[\s.\-]{0,3}\p{Nd}){6,8}(?!\p{N})/u', '[เบอร์โทร]', $s) ?? '';
    }

    /** @return array<string, array> */
    public function names(): array
    {
        return $this->map;
    }

    /**
     * ด่านสุดท้าย ตรวจทั้งคำขอกับทะเบียนผู้ติดต่อจริง เจอชื่อเต็ม เบอร์ หรืออีเมลแม้ชิ้นเดียว ห้ามส่ง
     *
     * @param  iterable<Contact>  $contacts
     */
    public static function leaks(string $text, iterable $contacts): bool
    {
        $low = mb_strtolower($text);
        $num = (string) preg_replace('/[\s.\-()]+/', '', $text);
        foreach ($contacts as $c) {
            $b = self::forms($c->name)['b'] ?? '';
            if ((mb_strlen($b) >= 5 && str_contains($low, mb_strtolower($b))) || ($c->email && str_contains($low, mb_strtolower($c->email))) || ($c->phone_key && strlen($c->phone_key) >= 9 && str_contains($num, $c->phone_key))) {
                return true;
            }
        }

        return false;
    }

    /** ใส่ชื่อกลับ ผู้ติดต่อที่ถูกลบแล้วแสดงว่า ผู้ติดต่อ */
    public static function restore(array $data, array $names): array
    {
        if (! $names) {
            return $data;
        }
        $who = Contact::whereKey(array_filter(array_column($names, 'c')))->pluck('name', 'id');
        $put = [];
        foreach ($names as $tag => $n) {
            $put['['.$tag.']'] = $n['c'] ? (isset($who[$n['c']]) ? (self::forms($who[$n['c']])[$n['f']] ?? self::forms($who[$n['c']])['b'] ?? 'ผู้ติดต่อ') : 'ผู้ติดต่อ') : $n['v'];
        }
        array_walk_recursive($data, function (&$v) use ($put) {
            if (is_string($v)) {
                $v = preg_replace('/คุณ\s*คุณ/u', 'คุณ', strtr($v, $put));
            }
        });

        return $data;
    }
}
