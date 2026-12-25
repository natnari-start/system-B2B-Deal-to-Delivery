<?php

namespace App\Http\Controllers;

use App\Models\WebInquiry;
use App\Services\WebLeads;
use App\Services\WorkspaceContext;
use App\Support\Permissions;
use App\Support\Storefront;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** คำขอที่ลูกค้าส่งจากหน้าเว็บ ผู้ดูแลทั้งทีมเห็นทุกราย เซลส์เห็นของลีดที่ตัวเองดูแล */
class WebInquiryController extends Controller
{
    public function index(Request $request, WorkspaceContext $ctx)
    {
        $u = $request->user();
        $base = fn () => WebInquiry::here()->seenBy($u);
        $q = Ui::q('q');
        $rows = $base()->with('lead.owner', 'product', 'contact')->when(Ui::q('k') === 'wait', fn ($x) => $x->waiting())->when(Ui::q('k') === 'block', fn ($x) => $x->where('was_blocked', true))
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('company', 'like', Ui::like($q))->orWhere('name', 'like', Ui::like($q))->orWhere('message', 'like', Ui::like($q))->orWhereRelation('product', 'name', 'like', Ui::like($q))))
            ->latest('id')->paginate(Ui::perPage());
        $from = today()->subDays(29)->toDateString();
        $stat = DB::table('product_stats')->join('products', 'products.id', '=', 'product_stats.product_id')->where('products.workspace_id', $ctx->id())->where('day', '>=', $from);

        return view('web.index', ['rows' => $rows, 'on' => Storefront::on() && Storefront::space()?->id === $ctx->id(), 'n' => ['wait' => $base()->waiting()->count(), 'month' => $base()->where('created_at', '>=', $from)->count(), 'block' => $base()->where('was_blocked', true)->waiting()->count(), 'views' => (int) (clone $stat)->sum('views')],
            'top' => (clone $stat)->selectRaw('products.id, products.name, sum(views) v, sum(asks) a')->groupBy('products.id', 'products.name')->orderByDesc('a')->orderByDesc('v')->limit(8)->get(), 'manage' => $u->can(Permissions::MANAGE)]);
    }

    public function done(Request $request, int $inquiry)
    {
        $q = $this->find($request, $inquiry);
        $q->update($q->done_at ? ['done_at' => null, 'done_by' => null] : ['done_at' => now(), 'done_by' => $request->user()->id]);

        return Ui::done($q->done_at ? 'จัดการแล้ว' : 'กลับไปรอติดต่อ', undo: $q->done_at ? route('web.done', $q) : null);
    }

    public function spam(Request $request, int $inquiry, WebLeads $web)
    {
        return Ui::done($web->spam($this->find($request, $inquiry)) ? 'ซ่อนแล้ว และย้ายลีดนี้ลงถังขยะ' : 'ซ่อนแล้ว ลีดยังอยู่เพราะมีข้อมูลอื่น');
    }

    private function find(Request $request, int $id): WebInquiry
    {
        $q = WebInquiry::here()->seenBy($request->user())->with('lead')->findOrFail($id);
        abort_unless($q->lead->editableBy($request->user()), 403);

        return $q;
    }
}
