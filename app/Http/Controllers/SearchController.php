<?php

namespace App\Http\Controllers;

use App\Models\Deal;
use App\Models\Lead;
use App\Models\PlaybookVersion;
use App\Models\Product;
use App\Services\Playbook\Playbook;
use App\Services\WorkspaceContext;
use App\Support\Permissions;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;

/** ค้นหาข้อมูลจาก Ctrl K เฉพาะในพื้นที่ทำงานที่เปิดอยู่ และเฉพาะเรื่องที่มีสิทธิ์เห็น */
class SearchController extends Controller
{
    public function __invoke(Request $request, WorkspaceContext $ctx)
    {
        $q = Ui::q('q');
        $ws = $ctx->current();
        if (mb_strlen($q) < 2 || ! $ws) {
            return response()->json([]);
        }
        $like = Ui::like($q);
        $u = $request->user();
        $out = collect();
        if ($u->can(Permissions::LEADS)) {
            $out = $out->concat(Lead::here()->with('industry')->where(fn ($x) => $x->where('company', 'like', $like)->orWhereHas('contacts', fn ($c) => $c->where(fn ($y) => $y->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like))))
                ->orderBy('company')->limit(6)->get()->map(fn ($l) => ['label' => $l->company, 'sub' => 'ลีด '.$l->industry?->name, 'icon' => 'building', 'url' => route('leads.show', $l)]));
        }
        if ($u->can(Permissions::LEADS)) {
            $out = $out->concat(Deal::here()->alive()->with('lead')->where(fn ($x) => $x->where('name', 'like', $like)->orWhere('close_ref', 'like', $like))->latest('id')->limit(4)->get()->map(fn ($d) => ['label' => $d->name, 'sub' => 'ดีลของ '.$d->lead->company, 'icon' => 'briefcase', 'url' => route('deals.show', $d)]));
        }
        $out = $out->concat(Product::here()->with('vendor')->where('name', 'like', $like)->orderBy('name')->limit(4)->get()
            ->map(fn ($p) => ['label' => $p->name, 'sub' => 'สินค้าของ '.$p->vendor->name, 'icon' => 'box-seam', 'url' => route('catalog.index', ['q' => $p->name, 'vendor' => $p->vendor_id])]));
        foreach (app(Playbook::class)->live()->sections as $s) {
            [$t, $i] = PlaybookVersion::SECTIONS[$s->item] ?? ['', ''];
            if ($t !== '' && (mb_stripos($t, $q) !== false || mb_stripos($s->body, $q) !== false)) {
                $out->push(['label' => $t, 'sub' => 'คู่มือขาย', 'icon' => $i, 'url' => route('playbook.section', $s->item)]);
            }
        }
        if ($u->can(Permissions::TEAM)) {
            $out = $out->concat($ws->users()->where(fn ($x) => $x->where('name', 'like', $like)->orWhere('email', 'like', $like))->orderBy('name')->limit(4)->get()
                ->map(fn ($m) => ['label' => $m->name, 'sub' => $m->roleLabel($ws->id).' '.$m->email, 'icon' => 'person', 'url' => route('settings.team.index', ['q' => $m->email])]));
        }

        return response()->json($out->values());
    }
}
