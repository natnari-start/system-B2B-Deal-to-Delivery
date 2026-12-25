<?php

namespace App\Support;

use App\Models\Product;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * หน้าเว็บสาธารณะอ่านสินค้าผ่านที่นี่เท่านั้น ส่งออกเป็นอาร์เรย์เฉพาะช่องที่ลูกค้าเห็นได้
 * โน้ตภายใน ผู้ให้บริการ และจำนวนลีด ไม่มีทางหลุดถึงหน้าเว็บ ชื่อบริษัทเจ้าของแสดงเมื่อเปิดไว้
 */
class Storefront
{
    public const CONSENT = 'ยินยอมให้ {องค์กร} ใช้ชื่อ เบอร์ และอีเมลนี้ติดต่อกลับเรื่องที่ส่งมา';

    public const MAIL = 'รับข้อมูลสินค้าและข่าวจาก {องค์กร} ทางอีเมล ยกเลิกได้ทุกเมื่อ';

    /** สีและไอคอนของหมวดที่ยังไม่มีรูปสินค้า หมวดเดิมได้สีเดิมเสมอ */
    private const TONES = [['#1d4ed8', '#38bdf8'], ['#6d28d9', '#c084fc'], ['#0f766e', '#5eead4'], ['#b45309', '#fcd34d'], ['#be185d', '#fda4af'], ['#15803d', '#a3e635'], ['#334155', '#94a3b8']];

    public static function on(): bool
    {
        return setting('web.on') === '1' && self::space() !== null;
    }

    /** พื้นที่ทำงานที่ขึ้นเว็บ มีได้ที่เดียว ยังไม่เลือกใช้พื้นที่แรก */
    public static function space(): ?Workspace
    {
        $id = (int) setting('web.workspace');
        $r = request()->attributes;
        if (! $r->has('web.space.'.$id)) {
            $r->set('web.space.'.$id, Workspace::where('is_active', true)->when($id, fn ($q) => $q->whereKey($id))->orderBy('id')->first());
        }

        return $r->get('web.space.'.$id);
    }

    /** แสดงลิงก์ไปหน้าเว็บให้คนนี้ไหม ปิดอยู่มีเฉพาะคนที่แก้แคตตาล็อกได้ที่เปิดดูตัวอย่างได้ */
    public static function linked(User $u): bool
    {
        return self::on() || self::preview($u);
    }

    public static function preview(?User $u): bool
    {
        return $u !== null && $u->is_active && ($u->can(Permissions::SETTINGS) || ($s = self::space()) !== null && $u->allowedTo(Permissions::CATALOG, $s->id));
    }

    /** @return Builder<Product> สินค้าที่ขึ้นเว็บตอนนี้ */
    public static function products(): Builder
    {
        return Product::query()->where('products.workspace_id', self::space()?->id ?? 0)->where('products.is_active', true)->where('products.on_web', true)->whereRelation('vendor', 'is_active', true)->with('vendor', 'category', 'photos');
    }

    public static function card(Product $p): array
    {
        $x = $p->photos->first();
        $cat = $p->category?->name;

        return [
            'id' => $p->id, 'name' => $p->name, 'url' => route('shop.item', ['item' => $p->id, 'slug' => self::slug($p->name)]), 'cat' => $cat, 'cat_url' => $p->category ? route('shop.cat', ['cat' => $p->category->id, 'slug' => self::slug($cat)]) : null,
            'teaser' => $p->web_teaser ?: Str::limit(trim((string) preg_replace('/\s+/u', ' ', (string) $p->detail)), 130), 'price' => $p->price_text, 'pin' => (bool) $p->web_pin, 'by' => setting('web.vendor') === '1' ? $p->vendor->name : null,
            'photo' => $x ? public_file($x->path) : null, 'thumb' => $x ? public_file($x->thumb) : null, 'tone' => self::tone($cat ?? $p->name), 'icon' => self::icon($p->name.' '.$cat),
        ];
    }

    public static function full(Product $p): array
    {
        return self::card($p) + ['photos' => $p->photos->map(fn ($x) => ['full' => public_file($x->path), 'thumb' => public_file($x->thumb)])->all(), 'detail' => $p->detail, 'fit' => $p->fit, 'points' => self::lines($p->web_points)];
    }

    /** ข้อมูลติดต่อบนเว็บ ช่องที่ไม่ได้กรอกใช้ขององค์กร */
    public static function contact(): array
    {
        $phone = setting('web.phone') ?: setting('org.phone');

        return ['name' => setting('org.name', config('dealone.name')), 'phone' => $phone, 'tel' => $phone ? preg_replace('/[^0-9+]/', '', $phone) : null, 'email' => setting('web.email') ?: setting('org.email'), 'address' => setting('org.address'), 'hours' => setting('web.hours'), 'line' => self::line()];
    }

    public static function line(): ?string
    {
        $x = trim((string) setting('web.line'));

        return $x === '' ? null : (preg_match('#^https://(lin\.ee|line\.me|page\.line\.me)/#', $x) ? $x : 'https://line.me/R/ti/p/'.(str_starts_with($x, '@') ? '%40'.rawurlencode(substr($x, 1)) : '~'.rawurlencode($x)));
    }

    public static function url(?string $x): ?string
    {
        return $x && preg_match('#^https?://#i', $x) ? $x : null;
    }

    public static function consent(string $text = self::CONSENT): string
    {
        return strtr($text, ['{องค์กร}' => setting('org.name', config('dealone.name'))]);
    }

    public static function slug(string $s): string
    {
        return trim((string) preg_replace('/-+/', '-', (string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '-', mb_strtolower($s))), '-') ?: 'item';
    }

    /** @return array<int, string> */
    public static function lines(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $text))));
    }

    /** @return array{0: string, 1: string} */
    public static function tone(string $s): array
    {
        return self::TONES[crc32($s) % count(self::TONES)];
    }

    /** ไอคอนเดาจากคำในชื่อ ไม่ตรงคำไหนใช้กล่อง */
    public static function icon(string $s): string
    {
        foreach (['telephone' => 'โทร|สาย|คอลเซ็นเตอร์|call|ivr', 'chat-dots' => 'แชต|แชท|ไลน์|line|chat|bot|บอท', 'calendar-check' => 'จอง|คิว|นัด|booking|ปฏิทิน', 'file-earmark-text' => 'เอกสาร|ลายเซ็น|document|sign|สัญญา', 'calculator' => 'บัญชี|ภาษี|การเงิน|ใบแจ้งหนี้|account', 'people' => 'บุคคล|พนักงาน|hr|เงินเดือน|crm|ลูกค้า', 'box-seam' => 'สต็อก|สต๊อก|คลัง|stock|erp', 'shield-check' => 'ความปลอดภัย|กล้อง|security|cctv|สำรอง', 'cloud' => 'cloud|คลาวด์|server|โฮสต์|เว็บ', 'bar-chart' => 'รายงาน|วิเคราะห์|dashboard|bi|ข้อมูล', 'mortarboard' => 'อบรม|เรียน|training|สอน', 'tools' => 'ติดตั้ง|ซ่อม|บำรุง|ดูแล|บริการ'] as $i => $re) {
            if (preg_match('/'.$re.'/iu', $s)) {
                return $i;
            }
        }

        return 'box-seam';
    }
}
