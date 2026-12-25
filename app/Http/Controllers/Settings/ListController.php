<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Industry;
use App\Models\Lead;
use App\Models\ProductCategory;
use App\Models\Tag;
use App\Services\Audit;
use App\Services\WorkspaceContext;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** อุตสาหกรรม แท็ก และหมวดสินค้าของพื้นที่ที่เปิดอยู่ */
class ListController extends Controller
{
    /** ชื่อใน URL => [คลาส, ชื่อที่แสดง, ไอคอน, คำอธิบาย] */
    public const KINDS = [
        'industry' => [Industry::class, 'อุตสาหกรรม', 'buildings', 'ประเภทธุรกิจของลูกค้า ใช้กรองลีด'],
        'tag' => [Tag::class, 'แท็ก', 'tags', 'คำสั้น ๆ ไว้จัดกลุ่มลีดตามที่ทีมใช้'],
        'category' => [ProductCategory::class, 'หมวดสินค้า', 'grid', 'ใช้จัดกลุ่มและกรองแคตตาล็อก'],
    ];

    public function __construct(private Audit $audit, private WorkspaceContext $ctx) {}

    public function index()
    {
        $n = [
            'industry' => Lead::here()->whereNotNull('industry_id')->selectRaw('industry_id i, count(*) n')->groupBy('industry_id')->toBase()->pluck('n', 'i'),
            'tag' => DB::table('lead_tag')->join('leads', 'leads.id', '=', 'lead_id')->whereNull('leads.deleted_at')->where('workspace_id', $this->ctx->id())->selectRaw('tag_id i, count(*) n')->groupBy('tag_id')->pluck('n', 'i'),
            'category' => DB::table('products')->whereNull('deleted_at')->where('workspace_id', $this->ctx->id())->whereNotNull('product_category_id')->selectRaw('product_category_id i, count(*) n')->groupBy('product_category_id')->pluck('n', 'i'),
        ];

        return view('settings.lists', ['kinds' => self::KINDS, 'rows' => array_map(fn ($k) => $k[0]::here()->orderBy('name')->get(), self::KINDS), 'n' => $n]);
    }

    public function save(Request $request, string $kind, ?int $id = null)
    {
        [$class, $label] = self::KINDS[$kind];
        $row = $id ? $class::here()->findOrFail($id) : new $class(['workspace_id' => $this->ctx->id()]);
        $request->merge(['name' => trim((string) preg_replace('/\s+/u', ' ', (string) $request->input('name')))]);
        $row->name = $request->validate(['name' => ['required', 'string', 'max:80', Rule::unique($row->getTable())->where('workspace_id', $this->ctx->id())->ignore($id)]], ['name.unique' => 'มีชื่อนี้แล้ว'], ['name' => 'ชื่อ'])['name'];
        $row->save();
        $this->audit->log('catalog.list', ($id ? 'แก้ไข' : 'เพิ่ม').$label.' '.$row->name, [], $this->ctx->id());

        return Ui::done('บันทึก '.$row->name.' แล้ว');
    }

    public function destroy(string $kind, int $id)
    {
        [$class, $label] = self::KINDS[$kind];
        $row = $class::here()->findOrFail($id);
        if ($kind === 'industry' && ($c = Lead::where('industry_id', $id)->count())) {
            return Ui::fail('มีลีดใช้อุตสาหกรรมนี้ '.$c.' ราย เปลี่ยนอุตสาหกรรมของลีดก่อน');
        }
        $row->delete();
        $this->audit->log('catalog.list', 'ลบ'.$label.' '.$row->name, [], $this->ctx->id());

        return Ui::done('ลบ '.$row->name.' แล้ว');
    }
}
