<?php

namespace App\Services\Evidence;

/**
 * อ่านหน้าเว็บ 1 หน้าเมื่อผู้ใช้สั่ง ที่อยู่มาจากผู้ใช้จึงถือว่าไว้ใจไม่ได้:
 * รับเฉพาะ http และ https พอร์ตปกติ ทุก IP ของชื่อต้องเป็นอินเทอร์เน็ตสาธารณะ และต่อไปที่ IP ที่ตรวจแล้วเท่านั้น
 * ตรวจใหม่ทุกครั้งที่เว็บพาไปที่อื่น จำกัดเวลาและขนาด
 */
class WebReader
{
    public const BYTES = 1_500_000;

    public const CHARS = 20_000;

    private const HOPS = 3;

    /** @return array{url: string, title: string, text: string} */
    public function read(string $url): array
    {
        $url = preg_match('#^[a-z][a-z0-9+.\-]*:#i', trim($url)) ? trim($url) : 'https://'.trim($url);
        for ($i = 0; $i <= self::HOPS; $i++) {
            [$host, $port, $ip] = $this->target($url);
            $r = $this->fetch($url, $host, $port, $ip);
            if ($r['status'] >= 300 && $r['status'] < 400 && $r['location'] !== '') {
                $url = $this->join($url, $r['location']);

                continue;
            }
            if ($r['status'] !== 200) {
                throw new WebReadFailed('เว็บนี้ตอบกลับว่าเปิดไม่ได้ (รหัส '.$r['status'].') คัดลอกข้อความมาวางเองได้ที่ปุ่ม เพิ่มเอง');
            }
            if (! preg_match('#^(text/html|application/xhtml\+xml|text/plain)#i', $r['type'])) {
                throw new WebReadFailed('ลิงก์นี้ไม่ใช่หน้าเว็บ ถ้าเป็นเอกสารให้ดาวน์โหลดแล้วแนบที่ปุ่ม เพิ่มเอง');
            }

            return ['url' => $url] + $this->extract($r['body'], $r['type'], $host);
        }
        throw new WebReadFailed('เว็บนี้พาไปหลายหน้าเกินไป ลองใช้ลิงก์ของหน้าสุดท้าย');
    }

    /** @return array{0: string, 1: int, 2: string} */
    public function target(string $url): array
    {
        $u = parse_url($url);
        $scheme = strtolower($u['scheme'] ?? '');
        if (! $u || ! in_array($scheme, ['http', 'https'], true) || empty($u['host']) || isset($u['user']) || isset($u['pass']) || preg_match('/[\s\\\\\x00-\x1f]/', $url)) {
            throw new WebReadFailed('ใช้ได้เฉพาะลิงก์หน้าเว็บที่ขึ้นต้นด้วย http หรือ https');
        }
        $port = $u['port'] ?? ($scheme === 'https' ? 443 : 80);
        if (! in_array($port, [80, 443], true)) {
            throw new WebReadFailed('ใช้ได้เฉพาะเว็บที่เปิดพอร์ตปกติ');
        }
        $host = rtrim(strtolower(trim($u['host'], '[]')), '.');
        if (function_exists('idn_to_ascii') && preg_match('/[^\x20-\x7e]/', $host)) {
            $host = (string) idn_to_ascii($host);
        }
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : $this->resolve($host);
        if (! $ips) {
            throw new WebReadFailed('ไม่พบเว็บนี้ ตรวจตัวสะกดของลิงก์');
        }
        foreach ($ips as $ip) {
            if (! self::open($ip)) {
                throw new WebReadFailed('ลิงก์นี้ชี้ไปที่เครือข่ายภายใน เปิดให้ไม่ได้');
            }
        }

        return [$host, $port, $ips[0]];
    }

    /** IP ของอินเทอร์เน็ตสาธารณะเท่านั้น */
    public static function open(string $ip): bool
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE | FILTER_FLAG_GLOBAL_RANGE)) {
            return false;
        }
        $b = inet_pton($ip);
        if (strlen($b) === 4) {
            return ord($b[0]) < 224; // ตัด multicast
        }

        // IPv6 เฉพาะ 2000::/3 และตัดช่วงที่ซ่อน IPv4 ไว้ข้างใน (Teredo, 6to4)
        return (ord($b[0]) & 0xE0) === 0x20 && substr($b, 0, 4) !== "\x20\x01\x00\x00" && substr($b, 0, 2) !== "\x20\x02";
    }

    /** @return array<int, string> IPv4 มาก่อน */
    protected function resolve(string $host): array
    {
        $six = @dns_get_record($host, DNS_AAAA) ?: [];

        return array_values(array_unique([...(@gethostbynamel($host) ?: []), ...array_column($six, 'ipv6')]));
    }

    /** @return array{status: int, type: string, location: string, body: string} */
    protected function fetch(string $url, string $host, int $port, string $ip): array
    {
        if (! extension_loaded('curl')) {
            throw new WebReadFailed('โฮสต์นี้ยังไม่เปิดส่วนเสริม curl คัดลอกข้อความมาวางเองได้ที่ปุ่ม เพิ่มเอง');
        }
        $body = '';
        $loc = '';
        $c = curl_init();
        curl_setopt_array($c, [
            CURLOPT_URL => preg_replace('/#.*$/', '', $url), CURLOPT_RESOLVE => [$host.':'.$port.':'.(str_contains($ip, ':') ? "[$ip]" : $ip)], CURLOPT_PROXY => '', CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 12, CURLOPT_ENCODING => '', CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; DealOne)',
            CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml,text/plain;q=0.8', 'Accept-Language: th,en;q=0.7'],
            CURLOPT_HEADERFUNCTION => function ($c, $h) use (&$loc) {
                if (stripos($h, 'location:') === 0) {
                    $loc = trim(substr($h, 9));
                }

                return strlen($h);
            },
            CURLOPT_WRITEFUNCTION => function ($c, $s) use (&$body) {
                $body .= $s;

                return strlen($body) > self::BYTES ? 0 : strlen($s); // ใหญ่เกินหยุดรับทันที นับหลังคลายไฟล์บีบอัด
            },
        ]);
        curl_exec($c);
        $no = curl_errno($c);
        $status = (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        $type = (string) curl_getinfo($c, CURLINFO_CONTENT_TYPE);
        $peer = (string) curl_getinfo($c, CURLINFO_PRIMARY_IP);
        if ($no && ! ($no === CURLE_WRITE_ERROR && strlen($body) > self::BYTES)) {
            throw new WebReadFailed(match ($no) {
                CURLE_OPERATION_TIMEDOUT => 'เว็บนี้ตอบช้าเกินไป ลองใหม่ หรือคัดลอกข้อความมาวางเอง',
                CURLE_SSL_PEER_CERTIFICATE, CURLE_SSL_CONNECT_ERROR, 60 => 'ใบรับรอง https ของเว็บนี้ไม่ถูกต้อง',
                default => 'เชื่อมต่อเว็บนี้ไม่ได้ ลองใหม่ หรือคัดลอกข้อความมาวางเอง',
            });
        }
        if ($peer !== '' && ! self::open($peer)) {
            throw new WebReadFailed('ลิงก์นี้ชี้ไปที่เครือข่ายภายใน เปิดให้ไม่ได้');
        }

        return ['status' => $status, 'type' => $type, 'location' => $loc, 'body' => $body];
    }

    private function join(string $base, string $to): string
    {
        if (preg_match('#^[a-z][a-z0-9+.\-]*:#i', $to)) {
            return $to;
        }
        $b = parse_url($base);
        $root = $b['scheme'].'://'.$b['host'].(isset($b['port']) ? ':'.$b['port'] : '');
        if (str_starts_with($to, '//')) {
            return $b['scheme'].':'.$to;
        }

        return $root.(str_starts_with($to, '/') ? $to : rtrim(substr($b['path'] ?? '/', 0, (int) strrpos($b['path'] ?? '/', '/') + 1) ?: '/', ' ').$to);
    }

    /** @return array{title: string, text: string} */
    public function extract(string $body, string $type, string $host): array
    {
        $cs = preg_match('/charset=["\']?([\w\-]+)/i', $type, $m) || preg_match('/<meta[^>]+charset=["\']?([\w\-]+)/i', substr($body, 0, 4096), $m) ? strtolower($m[1]) : 'utf-8';
        if ($cs !== 'utf-8' && $cs !== 'utf8') {
            $cs = in_array($cs, ['tis-620', 'tis620', 'iso-8859-11', 'windows-874'], true) ? 'WINDOWS-874' : $cs;
            $body = @iconv($cs, 'UTF-8//IGNORE', $body) ?: $body;
        }
        $body = mb_scrub($body, 'UTF-8');
        if (stripos($type, 'text/plain') === 0) {
            return ['title' => $host, 'text' => $this->tidy($body)];
        }
        $title = preg_match('#<title[^>]*>(.*?)</title>#isu', $body, $m) ? $this->plain($m[1]) : '';
        $desc = preg_match('#<meta[^>]+name=["\']description["\'][^>]*content=(["\'])(.*?)\1#isu', $body, $m) ? $this->plain($m[2]) : '';
        // แปลงเป็น UTF-8 แล้ว ป้าย charset เดิมจะทำให้ตัวอ่านแปลงซ้ำ
        $body = preg_replace('/<meta[^>]+charset=[^>]*>/i', '', $body);
        $d = new \DOMDocument;
        $old = libxml_use_internal_errors(true);
        $d->loadHTML('<?xml encoding="UTF-8">'.$body, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($old);
        foreach (['script', 'style', 'noscript', 'svg', 'iframe', 'template', 'nav', 'header', 'footer', 'form', 'button', 'select'] as $tag) {
            foreach (iterator_to_array($d->getElementsByTagName($tag)) as $n) {
                $n->parentNode?->removeChild($n);
            }
        }
        foreach (['p', 'br', 'div', 'li', 'tr', 'h1', 'h2', 'h3', 'h4', 'h5', 'section', 'article', 'dd', 'dt'] as $tag) {
            foreach (iterator_to_array($d->getElementsByTagName($tag)) as $n) {
                $n->appendChild($d->createTextNode("\n"));
            }
        }
        $main = $d->getElementsByTagName('main')->item(0) ?? $d->getElementsByTagName('body')->item(0);
        $text = $this->tidy($main?->textContent ?? '');
        $text = trim($desc !== '' && ! str_contains($text, $desc) ? $desc."\n\n".$text : $text);
        if ($text === '') {
            throw new WebReadFailed('หน้านี้ไม่มีข้อความให้อ่าน เว็บอาจแสดงผลด้วยสคริปต์ คัดลอกข้อความมาวางเองได้ที่ปุ่ม เพิ่มเอง');
        }

        return ['title' => mb_substr($title !== '' ? $title : $host, 0, 200), 'text' => mb_substr($text, 0, self::CHARS)];
    }

    private function plain(string $s): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    private function tidy(string $s): string
    {
        $lines = array_map(fn ($l) => trim(preg_replace('/[^\S\n]+/u', ' ', $l)), preg_split('/\R/u', $s));
        $out = [];
        foreach ($lines as $l) {
            if ($l !== '' && end($out) !== $l) {
                $out[] = $l;
            }
        }

        return mb_substr(implode("\n", $out), 0, self::CHARS);
    }
}
