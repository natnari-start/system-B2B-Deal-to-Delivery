<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductPhoto;
use App\Services\Audit;
use App\Services\PhotoStore;
use App\Services\WorkspaceContext;
use App\Support\Storefront;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** รูปและข้อความของสินค้าที่ลูกค้าเห็นบนหน้าเว็บ แยกหน้าไว้ให้เห็นชัดว่าอะไรออกไปบ้าง */
class ProductWebController extends Controller
{
    private const PHOTOS = 8;

    public function __construct(private Audit $audit) {}

    public function edit(int $product, WorkspaceContext $ctx)
    {
        $p = $this->find($product)->load('vendor', 'category', 'photos');

        return view('catalog.web', ['p' => $p, 'c' => Storefront::full($p), 'here' => Storefront::space()?->id === $ctx->id(), 'max' => self::PHOTOS, 'stat' => DB::table('product_stats')->where('product_id', $p->id)->where('day', '>=', today()->subDays(29)->toDateString())->selectRaw('coalesce(sum(views), 0) v, coalesce(sum(asks), 0) a')->first()]);
    }

    public function update(Request $request, int $product)
    {
        $p = $this->find($product);
        $d = $request->validate(['on_web' => ['required', 'boolean'], 'web_pin' => ['required', 'boolean'], 'web_teaser' => ['nullable', 'string', 'max:200'], 'web_points' => ['nullable', 'string', 'max:2000'], 'detail' => ['nullable', 'string', 'max:3000'], 'fit' => ['nullable', 'string', 'max:2000'], 'price_text' => ['nullable', 'string', 'max:120']],
            [], ['web_teaser' => 'ประโยคสั้น', 'web_points' => 'จุดเด่น', 'detail' => 'ทำอะไรได้', 'fit' => 'เหมาะกับใคร', 'price_text' => 'ราคา']);
        $before = $p->getAttributes();
        $p->update($d + ['web_teaser' => null, 'web_points' => null, 'detail' => null, 'fit' => null, 'price_text' => null]);
        if ($diff = $this->audit->diff($p, $before)) {
            $this->audit->log('catalog.web', (isset($diff['on_web']) ? ($p->on_web ? 'เปิด' : 'ปิด').'สินค้าบนหน้าเว็บ ' : 'แก้หน้าเว็บของ ').$p->name, $diff, $p->workspace_id, 'product:'.$p->id);
        }

        return Ui::done($p->on_web ? 'บันทึกแล้ว ขึ้นบนหน้าเว็บ' : 'บันทึกแล้ว ยังไม่ขึ้นหน้าเว็บ', to: route('catalog.web', $p));
    }

    public function photos(Request $request, int $product, PhotoStore $store)
    {
        $p = $this->find($product);
        $left = self::PHOTOS - $p->photos()->count();
        $request->validate(['photos' => ['required', 'array', 'max:'.max(0, $left)], 'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:12288']], ['photos.required' => 'เลือกรูปก่อน', 'photos.max' => $left > 0 ? 'เพิ่มได้อีก '.$left.' รูป' : 'ครบ '.self::PHOTOS.' รูปแล้ว ลบรูปเก่าก่อน', 'photos.*.image' => 'ใช้ได้เฉพาะ JPG PNG หรือ WebP', 'photos.*.mimes' => 'ใช้ได้เฉพาะ JPG PNG หรือ WebP', 'photos.*.max' => 'แต่ละรูปต้องไม่เกิน 12 MB']);
        $sort = (int) $p->photos()->max('sort');
        foreach ($request->file('photos') as $f) {
            [$path, $thumb] = $store->write((string) file_get_contents($f->getRealPath()), 'products', 'photos');
            ProductPhoto::create(['product_id' => $p->id, 'path' => $path, 'thumb' => $thumb, 'sort' => ++$sort]);
        }
        $this->audit->log('catalog.web', 'เพิ่มรูปสินค้า '.$p->name, [], $p->workspace_id, 'product:'.$p->id);

        return Ui::done('เพิ่มรูปแล้ว', to: route('catalog.web', $p).'#photos');
    }

    public function cover(int $product, int $photo)
    {
        $p = $this->find($product);
        $x = $p->photos()->findOrFail($photo);
        $p->photos()->whereKeyNot($x->id)->get()->values()->each(fn ($y, $i) => $y->update(['sort' => $i + 1]));
        $x->update(['sort' => 0]);

        return Ui::done('ตั้งเป็นรูปหลักแล้ว');
    }

    public function drop(int $product, int $photo)
    {
        $this->find($product)->photos()->findOrFail($photo)->delete();

        return Ui::done('ลบรูปแล้ว');
    }

    private function find(int $id): Product
    {
        return Product::here()->findOrFail($id);
    }
}
