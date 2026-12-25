<?php

namespace App\Support\Notify;

use Illuminate\Support\Facades\Cache;

/** LINE Messaging API (LINE Notify ปิดบริการไปแล้ว ใช้ LINE OA ขององค์กรเอง) */
class Line extends Channel
{
    private const API = 'https://api.line.me/v2/bot/';

    public static function on(): bool
    {
        return setting('notify.line_token') !== null;
    }

    public static function send(string $to, string $text, string $key): array
    {
        if (! $token = self::secret('notify.line_token')) {
            return self::result(false, 'ยังไม่ได้ใส่ Channel access token');
        }
        $r = self::call(fn ($h) => $h->withToken($token)->withHeaders(['X-Line-Retry-Key' => $key])->post(self::API.'message/push', ['to' => $to, 'messages' => [['type' => 'text', 'text' => $text]]]));

        return match (true) {
            $r === null => self::result(false, 'ต่อ LINE ไม่ได้', true),
            // 409 = LINE รับข้อความนี้ไปแล้วตั้งแต่ครั้งก่อน
            $r->successful(), $r->status() === 409 => self::result(true),
            $r->status() === 401 => self::result(false, 'Channel access token ใช้ไม่ได้แล้ว ใส่ใหม่ที่ตั้งค่า'),
            $r->status() === 429 && str_contains((string) $r->json('message'), 'monthly') => self::result(false, 'ข้อความของเดือนนี้ครบโควตาแล้ว เพิ่มแพ็กเกจที่ LINE OA'),
            $r->status() === 429, $r->serverError() => self::result(false, 'LINE ตอบช้า จะลองใหม่', true),
            $r->status() === 400 => self::result(false, 'LINE ไม่รับปลายทางนี้ อาจบล็อกหรือออกจากกลุ่มแล้ว', gone: true),
            default => self::result(false, 'LINE ตอบ '.$r->status()),
        };
    }

    /** ชื่อและไอดีของ OA ใช้ตรวจว่า token ใช้ได้ */
    public static function info(string $token): ?array
    {
        $r = self::call(fn ($h) => $h->withToken($token)->get(self::API.'info'));

        return $r === null ? null : ($r->successful() ? ['ok' => true, 'id' => (string) $r->json('basicId'), 'name' => (string) $r->json('displayName')] : ['ok' => false]);
    }

    public static function setWebhook(string $url): bool
    {
        $token = self::secret('notify.line_token');

        return $token && (self::call(fn ($h) => $h->withToken($token)->put(self::API.'channel/webhook/endpoint', ['endpoint' => $url]))?->successful() ?? false);
    }

    /** ลายเซ็นของ LINE คำนวณจากเนื้อความดิบ */
    public static function signed(string $body, ?string $sign): bool
    {
        $secret = self::secret('notify.line_secret');

        return $secret && $sign && hash_equals(base64_encode(hash_hmac('sha256', $body, $secret, true)), $sign);
    }

    /** ตอบกลับในแชต ไม่นับโควตา */
    public static function reply(string $token, string $text): void
    {
        self::call(fn ($h) => $h->withToken((string) self::secret('notify.line_token'))->post(self::API.'message/reply', ['replyToken' => $token, 'messages' => [['type' => 'text', 'text' => $text]]]));
    }

    public static function nameOf(array $source): ?string
    {
        $path = match ($source['type'] ?? '') {
            'user' => 'profile/'.rawurlencode($source['userId']), 'group' => 'group/'.rawurlencode($source['groupId']).'/summary', default => null,
        };
        $r = $path ? self::call(fn ($h) => $h->withToken((string) self::secret('notify.line_token'))->get(self::API.$path)) : null;

        return $r?->successful() ? mb_substr((string) ($r->json('displayName') ?? $r->json('groupName')), 0, 150) ?: null : null;
    }

    /** จำนวนที่ส่งไปแล้วของเดือน ถามไม่เกินชั่วโมงละครั้ง @return ?array{used: int, max: ?int} */
    public static function quota(bool $ask = false): ?array
    {
        if ($ask && Cache::add('notify.line_quota_at', 1, 3600) && $token = self::secret('notify.line_token')) {
            $max = self::call(fn ($h) => $h->withToken($token)->get(self::API.'message/quota'));
            $used = self::call(fn ($h) => $h->withToken($token)->get(self::API.'message/quota/consumption'));
            if ($max?->successful() && $used?->successful()) {
                Cache::put('notify.line_quota', ['used' => (int) $used->json('totalUsage'), 'max' => $max->json('type') === 'limited' ? (int) $max->json('value') : null], now()->addDays(3));
            }
        }

        return Cache::get('notify.line_quota');
    }
}
