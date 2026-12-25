<?php

namespace App\Support\Notify;

/** Telegram Bot API ผูกบัญชีด้วยการอ่านข้อความล่าสุดของบอต ใช้ได้แม้เว็บยังไม่มี https */
class Telegram extends Channel
{
    private const API = 'https://api.telegram.org/bot';

    public static function on(): bool
    {
        return setting('notify.tg_token') !== null;
    }

    public static function send(string $to, string $text, string $key): array
    {
        if (! $token = self::secret('notify.tg_token')) {
            return self::result(false, 'ยังไม่ได้ใส่ token ของบอต');
        }
        $r = self::call(fn ($h) => $h->post(self::API.$token.'/sendMessage', ['chat_id' => $to, 'text' => $text, 'disable_web_page_preview' => true]));

        return match (true) {
            $r === null => self::result(false, 'ต่อ Telegram ไม่ได้', true),
            $r->successful() => self::result(true),
            $r->status() === 401, $r->status() === 404 => self::result(false, 'token ของบอตใช้ไม่ได้แล้ว ใส่ใหม่ที่ตั้งค่า'),
            $r->status() === 429, $r->serverError() => self::result(false, 'Telegram ตอบช้า จะลองใหม่', true),
            $r->status() === 403, $r->status() === 400 => self::result(false, 'บอตส่งหาปลายทางนี้ไม่ได้ อาจถูกบล็อกหรือออกจากกลุ่มแล้ว', gone: true),
            default => self::result(false, 'Telegram ตอบ '.$r->status()),
        };
    }

    public static function info(string $token): ?array
    {
        $r = self::call(fn ($h) => $h->get(self::API.$token.'/getMe'));

        return $r === null ? null : ($r->successful() && $r->json('ok') ? ['ok' => true, 'id' => (string) $r->json('result.username'), 'name' => (string) $r->json('result.first_name')] : ['ok' => false]);
    }

    /** ข้อความที่ส่งถึงบอต @return ?array<int, array{chat: string, type: string, name: string, text: string}> ว่าง = ถามไม่ได้ */
    public static function updates(int $from): ?array
    {
        $token = self::secret('notify.tg_token');
        $r = $token ? self::call(fn ($h) => $h->get(self::API.$token.'/getUpdates', ['offset' => $from, 'timeout' => 0, 'allowed_updates' => '["message"]'])) : null;
        if (! $r?->successful()) {
            return null;
        }

        return array_map(fn ($u) => [
            'id' => (int) $u['update_id'], 'chat' => (string) ($u['message']['chat']['id'] ?? ''), 'type' => (string) ($u['message']['chat']['type'] ?? ''),
            'name' => mb_substr(trim((string) ($u['message']['chat']['title'] ?? ($u['message']['chat']['first_name'] ?? '').' '.($u['message']['chat']['last_name'] ?? ''))), 0, 150), 'text' => (string) ($u['message']['text'] ?? ''),
        ], $r->json('result') ?? []);
    }
}
