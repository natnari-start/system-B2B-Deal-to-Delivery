<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\WebInquiry;
use App\Services\WebLeads;
use App\Support\LeadKeys;
use App\Support\Storefront;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** หน้าเว็บแคตตาล็อกที่ลูกค้าเห็นโดยไม่ต้องเข้าสู่ระบบ */
class StorefrontController extends Controller
{
    /** รับฟอร์มได้ต่อวันทั้งเว็บ เกินนี้แปลว่าถูกยิงเข้ามา */
    private const DAILY = 200;

    public function index(?int $cat = null, ?string $slug = null)
    {
        $cats = ProductCategory::whereIn('id', Storefront::products()->select('product_category_id'))->withCount(['products as n' => fn ($q) => $q->whereIn('id', Storefront::products()->select('products.id'))])->orderByDesc('n')->orderBy('name')->get();
        $here = $cat === null ? null : ($cats->firstWhere('id', $cat) ?? abort(404));
        if ($here && $slug !== Storefront::slug($here->name)) {
            return redirect()->route('shop.cat', ['cat' => $here->id, 'slug' => Storefront::slug($here->name)], 301);
        }
        $q = mb_substr(Ui::q('q'), 0, 60);
        $rows = Storefront::products()->when($here, fn ($x) => $x->where('product_category_id', $here->id));
        foreach (preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY) as $w) {
            // ค้นเฉพาะช่องที่ลูกค้าเห็น ไม่งั้นเดาโน้ตภายในจากผลค้นหาได้
            $rows->where(fn ($x) => $x->where('products.name', 'like', Ui::like($w))->orWhere('web_teaser', 'like', Ui::like($w))->orWhere('detail', 'like', Ui::like($w))->orWhere('fit', 'like', Ui::like($w))->orWhere('web_points', 'like', Ui::like($w))->orWhereRelation('category', 'name', 'like', Ui::like($w)));
        }
        $rows = $rows->orderByDesc('web_pin')->orderBy('products.name')->orderBy('products.id')->paginate(12)->withQueryString();
        $first = ! $here && $q === '' && $rows->onFirstPage();

        return view('shop.index', [
            'items' => $rows->through(fn ($p) => Storefront::card($p)), 'here' => $here?->name, 'cat' => $here?->id, 'q' => $q, 'first' => $first,
            'cats' => $cats->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'n' => $c->n, 'url' => route('shop.cat', ['cat' => $c->id, 'slug' => Storefront::slug($c->name)]), 'tone' => Storefront::tone($c->name), 'icon' => Storefront::icon($c->name)])->all(),
            'pins' => $first ? Storefront::products()->where('web_pin', true)->has('photos')->orderBy('products.name')->limit(3)->get()->map(fn ($p) => Storefront::full($p))->all() : [],
        ]);
    }

    public function show(Request $request, int $item, ?string $slug = null)
    {
        $p = Storefront::products()->find($item);
        $more = fn (?Product $p) => Storefront::products()->when($p, fn ($q) => $q->whereKeyNot($p->id)->orderByRaw('case when product_category_id = ? then 0 else 1 end', [(int) $p->product_category_id]))->orderByDesc('web_pin')->orderBy('products.name')->limit(8)->get()->map(fn ($x) => Storefront::card($x))->all();
        if (! $p) {
            return response()->view('shop.gone', ['more' => $more(null)], 404);
        }
        $c = Storefront::full($p);
        if ($slug !== Storefront::slug($p->name)) {
            return redirect()->to($c['url'], 301);
        }
        if (! $request->user() && ! preg_match('/bot|crawl|spider|slurp|facebookexternalhit|line-poker|preview/i', (string) $request->userAgent())) {
            $this->count($p->id, 'views');
        }

        return view('shop.item', ['c' => $c, 'more' => $more($p)]);
    }

    public function contact()
    {
        return view('shop.contact');
    }

    public function privacy()
    {
        return view('shop.privacy');
    }

    /** ลูกค้าส่งฟอร์ม กลายเป็นลีดพร้อมเวลายินยอม */
    public function ask(Request $request, WebLeads $web)
    {
        // ช่องล่อบอต คนจริงมองไม่เห็นจึงไม่กรอก ตอบเหมือนสำเร็จบอตจะได้ไม่ลองใหม่
        if ($request->filled('website')) {
            return $this->thanks($request);
        }
        $d = $request->validate([
            'item' => ['nullable', 'integer'], 'company' => ['required', 'string', 'min:2', 'max:160'], 'name' => ['required', 'string', 'max:120'], 'phone' => ['required', 'string', 'max:30', fn ($a, $v, $fail) => preg_match('/^0\d{8,9}$/', (string) LeadKeys::phone($v)) ? null : $fail('ใส่เบอร์โทร 9 ถึง 10 หลัก')],
            'email' => ['nullable', 'email:rfc', 'max:120', 'required_if:mail_ok,1'], 'message' => ['nullable', 'string', 'max:1000', fn ($a, $v, $fail) => preg_match_all('#https?://|www\.#i', (string) $v) > 2 ? $fail('ใส่ลิงก์ได้ไม่เกิน 2 ลิงก์') : null],
            'mail_ok' => ['nullable', 'boolean'], 'consent' => ['accepted'], 't' => ['nullable', 'string', 'max:500'],
        ], ['consent.accepted' => 'ติ๊กยินยอมก่อนส่ง เราจะได้ติดต่อกลับได้', 'email.required_if' => 'ใส่อีเมลที่อยากรับข้อมูล'], ['company' => 'ชื่อบริษัท', 'name' => 'ชื่อ', 'phone' => 'เบอร์โทร', 'email' => 'อีเมล', 'message' => 'ข้อความ']);
        // คนพิมพ์ครบทุกช่องใน 2 วินาทีไม่ได้
        $at = rescue(fn () => (int) Crypt::decryptString((string) ($d['t'] ?? '')), 0, false);
        if ($at === 0 || time() - $at < 2) {
            throw ValidationException::withMessages(['company' => 'ส่งไม่สำเร็จ รอสักครู่แล้วกดส่งอีกครั้ง']);
        }
        $ws = Storefront::space() ?? abort(404);
        if (WebInquiry::where('workspace_id', $ws->id)->where('created_at', '>=', today())->count() >= self::DAILY) {
            throw ValidationException::withMessages(['company' => 'ตอนนี้มีคนส่งเข้ามามาก ลองใหม่พรุ่งนี้หรือโทรหาเรา']);
        }
        $p = ($d['item'] ?? null) ? Storefront::products()->find($d['item']) ?? throw ValidationException::withMessages(['company' => 'สินค้านี้ไม่ได้ขายแล้ว ลองดูรายการอื่นหรือส่งข้อความที่หน้าติดต่อ']) : null;
        $clean = fn (?string $s) => ($s = trim((string) preg_replace('/\s+/u', ' ', (string) $s))) === '' ? null : $s;
        $q = $web->take($ws, ['company' => $clean($d['company']) ?? '-', 'name' => $clean($d['name']) ?? '-', 'phone' => $clean($d['phone']), 'email' => $clean($d['email'] ?? null), 'message' => trim((string) ($d['message'] ?? '')) ?: null, 'mail_ok' => (bool) ($d['mail_ok'] ?? false)], $p);
        if ($q && $p) {
            $this->count($p->id, 'asks');
        }

        return $this->thanks($request);
    }

    public function sitemap()
    {
        $urls = [[route('shop.index'), null], [route('shop.contact'), null]];
        foreach (Storefront::products()->orderBy('products.id')->limit(5000)->get() as $p) {
            $urls[] = [Storefront::card($p)['url'], $p->updated_at->toDateString()];
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as [$u, $d]) {
            $xml .= '<url><loc>'.e($u).'</loc>'.($d ? '<lastmod>'.$d.'</lastmod>' : '').'</url>';
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /* ---------------- ภายใน ---------------- */

    private function thanks(Request $request)
    {
        $m = 'ส่งแล้ว ทีมงานจะติดต่อกลับ';

        return $request->expectsJson() ? response()->json(['ok' => true, 'message' => $m]) : redirect()->route('shop.contact')->with('sent', $m);
    }

    /** สถิติพลาดไม่กระทบหน้าที่ลูกค้าเปิด */
    private function count(int $product, string $col): void
    {
        $key = ['product_id' => $product, 'day' => today()->toDateString()];
        rescue(function () use ($key, $col) {
            DB::table('product_stats')->insertOrIgnore($key + ['views' => 0, 'asks' => 0]);
            DB::table('product_stats')->where($key)->increment($col);
        }, null, false);
    }
}
