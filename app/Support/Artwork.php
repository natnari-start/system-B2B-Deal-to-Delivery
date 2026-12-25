<?php

namespace App\Support;

/** ภาพใหญ่ของระบบ เจ้าของระบบเปลี่ยนเองได้ ไม่เปลี่ยนใช้ภาพที่มากับระบบ */
class Artwork
{
    /** key => [ชื่อ, คำอธิบาย, ไฟล์ตั้งต้น, ด้านยาวสูงสุด] */
    public const SLOTS = [
        'login' => ['หน้าเข้าสู่ระบบ', 'เต็มพื้นที่ด้านซ้ายบนจอคอมพิวเตอร์ แนะนำ 1400 x 1200 จุดสำคัญอยู่กลางภาพ', 'img/art-login.webp', 1600],
        'home' => ['หน้าหลัก', 'พื้นหลังแถบทักทาย แนะนำแนวนอน 1800 x 720 มีข้อความทับด้านซ้าย', 'img/home-hero.webp', 1800],
        'web' => ['หน้าเว็บแคตตาล็อก', 'ภาพใหญ่หน้าแรกที่ลูกค้าเห็น แนะนำแนวนอน 1920 x 800 รูปทีมงานหรือหน้างานจริง มีข้อความทับด้านซ้าย', 'img/home-hero.webp', 1920],
    ];

    public static function base(string $slot): string
    {
        return asset(self::SLOTS[$slot][2]);
    }

    public static function url(string $slot): string
    {
        return public_file(setting('artwork.'.$slot)) ?? self::base($slot);
    }
}
