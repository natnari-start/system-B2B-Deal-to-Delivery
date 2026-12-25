<?php

/* DealOne - Developed by Naiyachon Ponthong */
return [
    'name' => 'DealOne',
    'tagline' => 'ระบบขาย B2B ตั้งแต่ก่อนโทรถึงส่งมอบ',

    // เวอร์ชันของโค้ด เพิ่มทุกครั้งที่ส่งชุดใหม่ ระบบจะพาเจ้าของระบบไปหน้า /update เอง
    'version' => '1.0.0',

    // preboot ตั้งเป็น true ตอนสร้าง .env ให้ครั้งแรก ตัวติดตั้งตั้งกลับเป็น false ตอนติดตั้งเสร็จ
    'install_pending' => (bool) env('DEALONE_INSTALL_PENDING', false),

    // เปลี่ยนเฉพาะตอนทดสอบกับเซิร์ฟเวอร์จำลอง
    'ai_url' => env('DEALONE_AI_URL', 'https://openrouter.ai/api/v1'),
    'notion_url' => env('DEALONE_NOTION_URL', 'https://api.notion.com'),

    // โฮสต์ที่ไม่มี cron: งานรายวันทำงานตอนมีคนเปิดเว็บแทน ตั้ง cron แล้วระบบจะไม่ใช้ทางนี้เอง
    'web_cron' => (bool) env('DEALONE_WEB_CRON', true),
];
