<?php

namespace App\Support;

/** รายชื่อรายงานและช่วงเวลาตั้งต้น range: month, year, due (เต็มเดือนรวมวันข้างหน้า) หรือ now (สถานะตอนนี้) */
class Reports
{
    public const GROUPS = ['deal' => ['ดีลและเงิน', 'primary'], 'work' => ['งานขายของทีม', 'success'], 'data' => ['ลีดและข้อมูลส่วนบุคคล', 'warning']];

    public const ALL = [
        'stage' => ['label' => 'ดีลตามขั้นและมูลค่า', 'icon' => 'bar-chart-steps', 'group' => 'deal', 'range' => 'now', 'sub' => 'ดีลที่กำลังขายแต่ละขั้น และของใคร', 'kw' => 'pipeline มูลค่า ขั้น'],
        'won' => ['label' => 'อัตราปิดได้และสาเหตุที่ไม่ได้งาน', 'icon' => 'trophy', 'group' => 'deal', 'range' => 'year', 'sub' => 'ปิดได้กี่ดีล เท่าไร และแพ้เพราะอะไร', 'kw' => 'ยอดขาย ปิดการขาย แพ้ ชนะ win rate'],
        'stuck' => ['label' => 'ดีลค้างนานและจุดติด', 'icon' => 'hourglass-split', 'group' => 'deal', 'range' => 'now', 'sub' => 'อยู่ขั้นเดิมกี่วัน ติดเรื่องอะไร คุยล่าสุดเมื่อไร', 'kw' => 'ค้าง เงียบ จุดติด'],
        'pay' => ['label' => 'งวดชำระและยอดค้าง', 'icon' => 'cash-coin', 'group' => 'deal', 'range' => 'due', 'sub' => 'งวดที่ครบกำหนด รับแล้ว และเลยกำหนด', 'kw' => 'เงิน รับเงิน ค้างรับ งวด'],
        'activity' => ['label' => 'กิจกรรมต่อเซลส์', 'icon' => 'person-lines-fill', 'group' => 'work', 'range' => 'month', 'sub' => 'สายที่โทร ได้คุย อีเมล งานที่เสร็จ และดีล', 'kw' => 'พนักงาน เซลส์ โทร ผลงาน'],
        'product' => ['label' => 'สินค้าที่นำเสนอและความสนใจ', 'icon' => 'emoji-smile', 'group' => 'work', 'range' => 'month', 'sub' => 'สินค้าไหนคุยบ่อย ลูกค้าสนใจแค่ไหน', 'kw' => 'สินค้า บริการ ความสนใจ นำเสนอ'],
        'source' => ['label' => 'แหล่งที่มาของลีด', 'icon' => 'signpost-split', 'group' => 'data', 'range' => 'year', 'sub' => 'ลีดมาจากไหน และทางไหนปิดได้จริง', 'kw' => 'ที่มา ช่องทาง ลีด'],
        'dnc' => ['label' => 'ห้ามติดต่อและคำขอของเจ้าของข้อมูล', 'icon' => 'slash-circle', 'group' => 'data', 'range' => 'year', 'sub' => 'ใครขอ เมื่อไร ใครบันทึก และคนที่ยังไม่ได้แจ้ง', 'kw' => 'pdpa ห้ามติดต่อ คัดค้าน'],
    ];
}
