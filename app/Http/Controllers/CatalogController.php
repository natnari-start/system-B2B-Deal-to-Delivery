<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Vendor;
use App\Services\Audit;
use App\Services\LeadService;
use App\Services\WorkspaceContext;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** สินค้า บริการ และบริษัทเจ้าของ ทุกคนในพื้นที่ดูได้ แก้ได้ตามสิทธิ์แคตตาล็อก */
class CatalogController extends Controller
{
    public function __construct(private Audit $audit, private WorkspaceContext $ctx, private LeadService $leads) {}

    public function index()
    {
        $q = Ui::q('q');
        $vendors = Vendor::here()->orderBy('name')->get();
        $cats = ProductCategory::here()->orderBy('name')->pluck('name', 'id');
        $on = fn ($x) => $x->where('products.is_active', true)->whereRelation('vendor', 'is_active', true);
        $rows = Product::here()->with('vendor', 'category')->withCount('leads')
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('products.name', 'like', Ui::like($q))->orWhere('provider', 'like', Ui::like($q))->orWhere('detail', 'like', Ui::like($q))->orWhere('fit', 'like', Ui::like($q))->orWhereHas('vendor', fn ($v) => $v->where('name', 'like', Ui::like($q)))))
            ->when(ctype_digit(Ui::q('vendor')), fn ($x) => $x->where('vendor_id', (int) Ui::q('vendor')))
            ->when(ctype_digit(Ui::q('cat')), fn ($x) => $x->where('product_category_id', (int) Ui::q('cat')))
            ->when(Ui::q('on') === '1', $on)->when(Ui::q('on') === 'web', fn ($x) => $on($x)->where('on_web', true))->when(Ui::q('on') === '0', fn ($x) => $x->where(fn ($y) => $y->where('products.is_active', false)->orWhereRelation('vendor', 'is_active', false)))
            ->orderBy(Vendor::select('name')->whereColumn('vendors.id', 'vendor_id'))->orderBy('products.name')->orderBy('products.id')->paginate(Ui::perPage([20, 50, 100]));

        return view('catalog.index', ['spaces' => $this->ctx->allowed()->except($this->ctx->id())->pluck('name', 'id')->all(), 'rows' => $rows, 'vendors' => $vendors, 'cats' => $cats, 'total' => Product::here()->count(), 'live' => $on(Product::here())->count(),
            'filters' => array_values(array_filter([
                ['name' => 'vendor', 'label' => 'บริษัทเจ้าของ', 'opts' => $vendors->pluck('name', 'id')->all()], ['name' => 'cat', 'label' => 'หมวด', 'opts' => $cats->all()], ['name' => 'on', 'label' => 'สถานะ', 'opts' => ['1' => 'เปิดขาย', '0' => 'ปิดอยู่', 'web' => 'อยู่บนเว็บ']],
            ], fn ($f) => $f['opts']))]);
    }

    public function panel(int $product)
    {
        $p = Product::here()->with('vendor', 'category')->findOrFail($product);

        return view('catalog.panel', ['p' => $p, 'leads' => $p->leads()->orderByDesc('updated_at')->limit(5)->get(), 'n' => $p->leads()->count()]);
    }

    public function store(Request $request)
    {
        $p = Product::create($this->read($request) + ['workspace_id' => $this->ctx->id()]);
        $this->audit->log('catalog.create', 'เพิ่มสินค้า '.$p->name.' ของ '.$p->vendor->name, [], $p->workspace_id, 'product:'.$p->id);

        return Ui::done('เพิ่ม '.$p->name.' แล้ว');
    }

    public function update(Request $request, int $product)
    {
        $p = Product::here()->findOrFail($product);
        $before = $p->getAttributes();
        $p->update($this->read($request, $p));
        if ($diff = $this->audit->diff($p, $before)) {
            $this->audit->log('catalog.update', 'แก้ไขสินค้า '.$p->name, $diff, $p->workspace_id, 'product:'.$p->id);
        }

        return Ui::done('บันทึกแล้ว');
    }

    public function destroy(int $product)
    {
        $p = Product::here()->findOrFail($product);
        $p->delete();
        $this->sync($p);
        $this->audit->log('catalog.delete', 'ลบสินค้า '.$p->name, [], $p->workspace_id, 'product:'.$p->id);

        return Ui::done('ลบ '.$p->name.' แล้ว', undo: route('catalog.restore', $p->id));
    }

    public function restore(int $product)
    {
        $p = Product::here()->onlyTrashed()->findOrFail($product);
        $p->restore();
        $this->sync($p);
        $this->audit->log('catalog.restore', 'กู้คืนสินค้า '.$p->name, [], $p->workspace_id, 'product:'.$p->id);

        return Ui::done('กู้คืน '.$p->name.' แล้ว');
    }

    /* ---------------- บริษัทเจ้าของ ---------------- */

    public function vendors()
    {
        return view('catalog.vendors', ['rows' => Vendor::here()->withCount(['products', 'products as live_count' => fn ($q) => $q->where('is_active', true)])->orderByDesc('is_active')->orderBy('name')->get()]);
    }

    public function saveVendor(Request $request, ?int $vendor = null)
    {
        $v = $vendor ? Vendor::here()->findOrFail($vendor) : new Vendor(['workspace_id' => $this->ctx->id()]);
        $d = $request->validate(['name' => ['required', 'string', 'max:160', Rule::unique('vendors')->where('workspace_id', $this->ctx->id())->ignore($v->id)], 'about' => ['nullable', 'string', 'max:500'], 'is_active' => ['required', 'boolean']],
            ['name.unique' => 'มีบริษัทชื่อนี้แล้ว'], ['name' => 'ชื่อบริษัท', 'about' => 'รายละเอียด']);
        $before = $v->getAttributes();
        $v->fill($d + ['about' => null])->save();
        $this->audit->log($vendor ? 'catalog.vendor' : 'catalog.create', ($vendor ? 'แก้ไข' : 'เพิ่ม').'บริษัทเจ้าของ '.$v->name, $vendor ? $this->audit->diff($v, $before) : [], $v->workspace_id);

        return Ui::done($vendor ? 'บันทึกแล้ว' : 'เพิ่ม '.$v->name.' แล้ว');
    }

    public function dropVendor(int $vendor)
    {
        $v = Vendor::here()->findOrFail($vendor);
        if ($v->products()->withTrashed()->exists()) {
            return Ui::fail('บริษัทนี้มีสินค้าอยู่ ปิดการใช้งานแทนการลบ');
        }
        $v->delete();
        $this->audit->log('catalog.delete', 'ลบบริษัทเจ้าของ '.$v->name, [], $v->workspace_id);

        return Ui::done('ลบ '.$v->name.' แล้ว');
    }

    /** คัดลอกสินค้าที่เปิดขายจากพื้นที่อื่น ชื่อที่มีอยู่แล้วข้าม ไม่ทับของเดิม */
    public function copy(Request $request)
    {
        $id = (int) $request->validate(['from' => ['required', Rule::in($this->ctx->allowed()->except($this->ctx->id())->modelKeys())]], [], ['from' => 'พื้นที่ต้นทาง'])['from'];
        $from = $this->ctx->allowed()->get($id);
        $ws = $this->ctx->id();
        [$new, $skip] = DB::transaction(function () use ($id, $ws) {
            $new = $skip = 0;
            foreach (Product::where('workspace_id', $id)->where('is_active', true)->whereRelation('vendor', 'is_active', true)->with('vendor', 'category')->orderBy('id')->get() as $p) {
                $v = Vendor::firstOrCreate(['workspace_id' => $ws, 'name' => $p->vendor->name], ['about' => $p->vendor->about, 'is_active' => true]);
                if (Product::withTrashed()->where('vendor_id', $v->id)->where('name', $p->name)->exists()) {
                    $skip++;

                    continue;
                }
                Product::create($p->only(['name', 'provider', 'price_text', 'detail', 'fit', 'note']) + ['workspace_id' => $ws, 'vendor_id' => $v->id, 'product_category_id' => $p->category ? $this->leads->named(ProductCategory::class, $p->category->name) : null, 'is_active' => true]);
                $new++;
            }

            return [$new, $skip];
        });
        if (! $new) {
            return Ui::fail($skip ? 'สินค้าของพื้นที่นั้นมีที่นี่ครบแล้ว' : 'พื้นที่นั้นยังไม่มีสินค้าที่เปิดขาย');
        }
        $this->audit->log('catalog.create', 'คัดลอกสินค้า '.$new.' รายการจาก '.$from->name, [], $ws);

        return Ui::done('คัดลอก '.$new.' รายการแล้ว'.($skip ? ' ข้ามที่มีอยู่แล้ว '.$skip.' รายการ' : ''));
    }

    /** ความพร้อมข้อโซลูชันของลีดที่เลือกสินค้านี้ไว้ */
    private function sync(Product $p): void
    {
        DB::transaction(fn () => Lead::whereHas('products', fn ($q) => $q->withTrashed()->whereKey($p->id))->get()->each(fn ($l) => $this->leads->refresh($l)));
    }

    private function read(Request $request, ?Product $p = null): array
    {
        $ws = $this->ctx->id();
        $d = $request->validate([
            'vendor_id' => ['required', Rule::exists('vendors', 'id')->where('workspace_id', $ws)],
            'name' => ['required', 'string', 'max:160', Rule::unique('products')->where('workspace_id', $ws)->where('vendor_id', (int) $request->input('vendor_id'))->whereNull('deleted_at')->ignore($p?->id)],
            'category' => ['nullable', 'string', 'max:80'], 'provider' => ['nullable', 'string', 'max:160'], 'price_text' => ['nullable', 'string', 'max:120'],
            'detail' => ['nullable', 'string', 'max:3000'], 'fit' => ['nullable', 'string', 'max:2000'], 'note' => ['nullable', 'string', 'max:2000'], 'is_active' => ['required', 'boolean'],
        ], ['name.unique' => 'บริษัทนี้มีสินค้าชื่อนี้แล้ว'], ['vendor_id' => 'บริษัทเจ้าของ', 'name' => 'ชื่อสินค้า', 'category' => 'หมวด', 'provider' => 'ผู้ให้บริการ', 'price_text' => 'ราคา', 'detail' => 'รายละเอียด', 'fit' => 'เหมาะกับใคร', 'note' => 'โน้ตภายใน']);
        $cat = trim((string) ($d['category'] ?? ''));
        unset($d['category']);

        return $d + ['product_category_id' => $cat === '' ? null : $this->leads->named(ProductCategory::class, $cat), 'provider' => null, 'price_text' => null, 'detail' => null, 'fit' => null, 'note' => null];
    }
}
