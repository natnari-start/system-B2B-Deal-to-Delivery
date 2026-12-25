<?php

namespace App\Support;

use App\Models\Contact;
use App\Models\User;

/** บทพูดแจ้งเจ้าของข้อมูลในสายแรก ข้อมูลที่หาเองต้องแจ้งเจ้าตัวภายใน DAYS วัน */
class Privacy
{
    public const DAYS = 30;

    public const SCRIPT = "สวัสดีค่ะ/ครับ {ผู้พูด} จาก {องค์กร} ได้ชื่อและเบอร์ของคุณ{ผู้ติดต่อ} มาจาก {ที่มา}\nเราเก็บไว้เพื่อติดต่อเรื่องงานของบริษัทคุณเท่านั้น ถ้าไม่สะดวกให้ติดต่อ บอกได้เลย เราจะหยุดทันที\nถ้าอยากดูหรือลบข้อมูล ติดต่อได้ที่ {ช่องทาง}";

    public static function raw(): string
    {
        return setting('privacy.script', self::SCRIPT);
    }

    public static function script(Contact $c, User $u): string
    {
        $who = preg_replace('/^คุณ\s*/u', '', $c->name);
        $way = trim(implode(' ', array_filter([setting('privacy.contact') ?: (setting('org.email') ?: setting('org.phone')), setting('privacy.url') ?: (Storefront::on() ? route('shop.privacy') : null)])));

        return strtr(self::raw(), ['{ผู้พูด}' => $u->name, '{องค์กร}' => setting('org.name', config('dealone.name')), '{ผู้ติดต่อ}' => $who, '{ที่มา}' => $c->knownOrigin() ?: '(บอกว่าได้ข้อมูลมาจากไหน)', '{ช่องทาง}' => $way ?: '(ใส่ช่องทางที่หน้าตั้งค่า)']);
    }
}
