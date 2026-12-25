<?php

namespace App\Services\Ai;

use App\Models\Lead;

/** ทดสอบโมเดลด้วยข้อมูลสมมติ ไม่แตะข้อมูลลูกค้าจริง */
class Probe
{
    public function __construct(private OpenRouter $ai) {}

    /** @return array{seconds: int, cost: int} */
    public function run(): array
    {
        $l = new Lead(['company' => 'บริษัท ตัวอย่างทดสอบ จำกัด']);
        $l->setRelation('industry', null)->setRelation('products', collect());
        $p = new Pack($l);
        $p->add('fact', 1, 'ทดสอบ', 'ลูกค้ายืนยัน', 'ช่วงเที่ยงลูกค้ารอคิวเกิน 30 นาที', now(), true, true);
        $p->add('fact', 2, 'ทดสอบ', 'มีที่มา', 'เพิ่งเปิดสาขาที่ 8 เมื่อเดือนที่แล้ว', now());
        $p->add('fact', 3, 'ทดสอบ', 'สันนิษฐาน', 'น่าจะยังจดคิวบนกระดาษ', now(), false);
        [$m, $schema, $max] = Tasks::brief($p, $l);
        $t = microtime(true);
        $r = $this->ai->ask((string) setting('ai.model'), $m, $schema, $max);
        $a = Tasks::checkBrief($r['data'], $p);
        if (preg_match_all('/\p{Thai}/u', $a['opening']) < 15) {
            throw new AiFailed('โมเดลนี้ไม่ได้ตอบเป็นภาษาไทย เลือกโมเดลอื่น');
        }

        return ['seconds' => (int) ceil(microtime(true) - $t), 'cost' => $r['cost']];
    }
}
