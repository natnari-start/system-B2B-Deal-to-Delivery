<?php

namespace App\Services\Playbook;

use Illuminate\Support\Str;

/** แสดง Markdown ของคู่มือ เนื้อหามาจากคนพิมพ์หรือ Notion จึงตัด HTML ลิงก์อันตราย และรูปจากเว็บอื่นออกเสมอ */
class Markdown
{
    public static function html(string $md): string
    {
        $h = Str::markdown($md, ['html_input' => 'strip', 'allow_unsafe_links' => false, 'max_nesting_level' => 30]);
        $h = preg_replace('/<img[^>]*>/i', '', $h);
        $h = preg_replace('#<(/?)h1\b#', '<$1h2', $h);
        $h = preg_replace('/<a href="(https?:[^"]*)"/', '<a href="$1" target="_blank" rel="noopener noreferrer"', $h);

        return str_replace(['<table>', '</table>'], ['<div class="table-responsive"><table class="table">', '</table></div>'], $h);
    }

    /** ข้อความล้วนสำหรับค้นหาและตัวอย่างสั้น */
    public static function plain(string $md): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(self::html($md)))));
    }
}
