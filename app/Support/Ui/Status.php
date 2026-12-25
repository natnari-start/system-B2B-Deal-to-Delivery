<?php

namespace App\Support\Ui;

/**
 * แผนที่สถานะที่เดียวของทั้งระบบ ป้าย ตัวกรอง และรายงานใช้ชุดเดียวกัน สีจึงไม่เพี้ยนกันคนละหน้า
 * ใช้ในหน้า: <x-ui.pill map="active" :status="$user->is_active" />
 * สีที่ใช้ได้: success (สำเร็จ) warning (รอทำ) danger (มีปัญหา) info (กำลังทำ) purple gold muted (ปิดแล้ว)
 */
class Status
{
    /** ชุด => ค่าในฐานข้อมูล => [สี, ข้อความ, ไอคอน] */
    public const MAP = [
        'active' => [
            '1' => ['success', 'ใช้งาน', 'check-circle'],
            '0' => ['muted', 'ปิดใช้งาน', 'pause-circle'],
        ],
        'lead' => [
            'new' => ['info', 'ใหม่', 'stars'],
            'talking' => ['success', 'กำลังคุย', 'chat-dots'],
            'paused' => ['warning', 'พักไว้', 'pause-circle'],
            'closed' => ['muted', 'ไม่ไปต่อ', 'x-circle'],
        ],
        'task' => [
            'planned' => ['info', 'วางแผน', 'calendar'],
            'doing' => ['warning', 'กำลังทำ', 'play-circle'],
            'done' => ['success', 'เสร็จแล้ว', 'check-circle'],
            'cancelled' => ['muted', 'ยกเลิก', 'x-circle'],
        ],
        'deal' => [
            'open' => ['info', 'กำลังทำ', 'briefcase'],
            'paused' => ['warning', 'พักไว้', 'pause-circle'],
            'lost' => ['muted', 'ไม่ได้งาน', 'x-circle'],
        ],
        'email' => [
            'draft' => ['warning', 'ร่าง', 'pencil'],
            'sending' => ['info', 'กำลังส่ง', 'hourglass-split'],
            'sent' => ['success', 'ส่งแล้ว', 'send-check'],
        ],
        'source' => [
            'draft' => ['warning', 'รออนุมัติ', 'hourglass-split'],
            'ok' => ['success', 'อนุมัติแล้ว', 'check-circle'],
            'dropped' => ['muted', 'เลิกใช้', 'x-circle'],
        ],
        'invite' => [
            'pending' => ['info', 'รอตอบรับ', 'hourglass-split'],
            'expired' => ['warning', 'หมดอายุ', 'calendar-x'],
            'accepted' => ['success', 'เข้าร่วมแล้ว', 'check-circle'],
            'cancelled' => ['muted', 'ยกเลิก', 'x-circle'],
        ],
    ];

    /** @return array{0: string, 1: string, 2: string} */
    public static function get(string $map, $value): array
    {
        $value = $value instanceof \BackedEnum ? $value->value : (is_bool($value) ? (int) $value : $value);

        return self::MAP[$map][(string) $value] ?? ['muted', (string) $value !== '' ? (string) $value : '-', 'dash-circle'];
    }

    /** ตัวเลือกของ dropdown จากชุดเดียวกัน */
    public static function opts(string $map): array
    {
        return array_map(fn ($s) => $s[1], self::MAP[$map] ?? []);
    }
}
