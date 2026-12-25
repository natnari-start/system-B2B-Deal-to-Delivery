<?php

namespace App\Services\Playbook;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/** อ่านหน้าใน Notion เป็น Markdown เรียกเฉพาะเซิร์ฟเวอร์ของ Notion ลิงก์จากผู้ใช้ใช้แค่เลขหน้า */
class Notion
{
    public const VERSION = '2026-03-11';

    public static function token(): ?string
    {
        $v = setting('notion.token');

        return $v === null ? null : rescue(fn () => Crypt::decryptString($v), null, false);
    }

    public static function on(): bool
    {
        return self::token() !== null;
    }

    /** เลขหน้า 32 ตัวจากลิงก์ ทั้งแบบเปิดเต็มหน้าและแบบเปิดซ้อน (?p=) */
    public static function pageId(string $url): ?string
    {
        $url = trim($url);
        if (! preg_match('#^[0-9a-f-]{32,36}$#i', $url) && ! preg_match('#^https://([a-z0-9-]+\.)*notion\.(so|com|site)/#i', $url)) {
            return null;
        }
        if (preg_match('/[?&]p=([0-9a-f]{32})/i', $url, $m)) {
            return strtolower($m[1]);
        }
        $path = str_replace('-', '', (string) strtok($url, '?#'));

        return preg_match('/([0-9a-f]{32})$/i', $path, $m) ? strtolower($m[1]) : null;
    }

    /** @return string ชื่อการเชื่อมต่อที่ Notion บอก */
    public function check(string $token): string
    {
        $r = $this->call('/v1/users/me', $token);

        return (string) ($r->json('name') ?: $r->json('bot.workspace_name') ?: 'Notion');
    }

    /** @return array{text: string, lost: int} lost = จำนวนชิ้นที่ Notion ไม่ส่งมา */
    public function page(string $id): array
    {
        $r = $this->call('/v1/pages/'.$id.'/markdown', self::token() ?? throw new PlaybookFailed('ยังไม่ได้เชื่อมกับ Notion ให้เจ้าของระบบใส่รหัสที่หน้าตั้งค่า'));
        $md = $r->json('markdown');
        if (! is_string($md)) {
            throw new PlaybookFailed('Notion ตอบกลับมาไม่ครบ ลองใหม่อีกครั้ง');
        }
        if ($r->json('truncated')) {
            throw new PlaybookFailed('หน้านี้ยาวเกินที่ Notion ส่งให้ได้ในครั้งเดียว แบ่งเป็นหน้าสั้นลงก่อน');
        }

        return self::clean($md);
    }

    private function call(string $path, string $token): Response
    {
        try {
            $r = Http::baseUrl(rtrim((string) config('dealone.notion_url'), '/'))->withToken($token)->withHeaders(['Notion-Version' => self::VERSION])->acceptJson()->withoutRedirecting()->connectTimeout(5)->timeout(12)->get($path);
        } catch (ConnectionException) {
            throw new PlaybookFailed('ต่อกับ Notion ไม่ได้ ตรวจอินเทอร์เน็ตของโฮสต์ แล้วลองใหม่');
        }
        if ($r->successful()) {
            return $r;
        }
        throw new PlaybookFailed(match ($r->status()) {
            401 => 'รหัสเชื่อมต่อ Notion ใช้ไม่ได้ ให้เจ้าของระบบใส่ใหม่ที่หน้าตั้งค่า',
            403 => 'การเชื่อมต่อนี้ไม่มีสิทธิ์อ่านเนื้อหา เปิดสิทธิ์อ่านที่ Notion ก่อน',
            404 => 'ไม่พบหน้านี้ หรือยังไม่ได้แชร์หน้าให้การเชื่อมต่อ',
            429 => 'เรียก Notion ถี่เกินไป รอ 1 นาทีแล้วลองใหม่',
            default => 'Notion ตอบกลับว่าใช้ไม่ได้ (รหัส '.$r->status().') ลองใหม่ภายหลัง',
        });
    }

    /** แปลง Markdown แบบของ Notion เป็น Markdown ทั่วไป @return array{text: string, lost: int} */
    public static function clean(string $md): array
    {
        $lost = preg_match_all('/<unknown\b[^>]*>/i', $md) + preg_match_all('/!\[[^\]]*\]\([^)]*\)/', $md);
        $md = preg_replace(['/<unknown\b[^>]*>/i', '/<\/unknown>/i', '/<empty-block\s*\/?>/i', '/!\[[^\]]*\]\([^)]*\)/'], '', str_replace("\r\n", "\n", $md));
        $md = preg_replace_callback('#<table\b.*?</table>#is', fn ($m) => self::table($m[0]), $md);
        $md = preg_replace_callback('#<(page|database)\b[^>]*\burl="(https?://[^"]+)"[^>]*>(.*?)</\1>#is', fn ($m) => '['.trim(strip_tags($m[3])).']('.$m[2].')', $md);
        $md = preg_replace(['#<br\s*/?>#i', '#</?[a-z][a-z0-9-]*(\s[^<>]*)?/?>#i', '/[ \t]*\{[a-z_]+="[^"}]*"(\s+[a-z_]+="[^"}]*")*\}/i'], ["\n", '', ''], $md);
        // Notion ย่อหน้าลูกด้วยแท็บ ถ้าไม่ได้อยู่ใต้รายการ Markdown ทั่วไปจะเห็นเป็นโค้ด
        $out = [];
        $list = $code = false;
        foreach (explode("\n", $md) as $l) {
            if (str_starts_with(ltrim($l), '```')) {
                $code = ! $code;
            }
            if (! $code && $l !== '' && ! preg_match('/^\s/', $l)) {
                $list = (bool) preg_match('/^([-*+]|\d+[.)])\s/', $l);
            }
            $out[] = ! $code && ! $list ? ltrim($l, "\t") : $l;
        }

        return ['text' => trim((string) preg_replace("/\n{3,}/", "\n\n", implode("\n", $out))), 'lost' => (int) $lost];
    }

    private static function table(string $html): string
    {
        preg_match_all('#<tr\b[^>]*>(.*?)</tr>#is', $html, $rows);
        $out = [];
        foreach ($rows[1] as $i => $r) {
            preg_match_all('#<t[dh]\b[^>]*>(.*?)</t[dh]>#is', $r, $c);
            $cells = array_map(fn ($x) => str_replace('|', '\|', trim((string) preg_replace('/\s+/u', ' ', strip_tags($x)))), $c[1]);
            $out[] = '| '.implode(' | ', $cells).' |';
            if ($i === 0) {
                $out[] = '|'.str_repeat(' --- |', max(1, count($cells)));
            }
        }

        return "\n".implode("\n", $out)."\n";
    }
}
