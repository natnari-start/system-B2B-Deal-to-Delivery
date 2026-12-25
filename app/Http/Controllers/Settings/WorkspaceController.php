<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Workspace;
use App\Services\Audit;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** พื้นที่ทำงาน: ปิดใช้งานแทนการลบ เพราะข้อมูลงานขายเก่ายังอ้างถึง */
class WorkspaceController extends Controller
{
    public function __construct(private Audit $audit) {}

    public function index(): View
    {
        $q = Ui::q('q');
        $rows = Ui::sort(Workspace::withCount(['users' => fn ($x) => $x->where('is_active', true), 'invitations' => fn ($x) => $x->open()]), ['code' => 'code', 'name' => 'name'], 'code', 'asc')
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('name', 'like', Ui::like($q))->orWhere('code', 'like', Ui::like($q))))
            ->when(in_array(Ui::q('status'), ['0', '1'], true), fn ($x) => $x->where('is_active', Ui::q('status') === '1'))
            ->paginate(Ui::perPage());

        return view('settings.workspaces', ['rows' => $rows]);
    }

    public function store(Request $request)
    {
        $w = Workspace::create($this->rules($request));
        $this->audit->log('workspace.create', 'เพิ่มพื้นที่ทำงาน '.$w->name, [], $w->id);

        return Ui::done('เพิ่ม '.$w->name.' แล้ว สลับไปพื้นที่นี้เพื่อเชิญทีม');
    }

    public function update(Request $request, Workspace $workspace)
    {
        $old = $workspace->getOriginal();
        $workspace->update($this->rules($request, $workspace));
        if ($d = $this->audit->diff($workspace, $old)) {
            $this->audit->log('workspace.update', 'แก้ไขพื้นที่ทำงาน '.$workspace->name, $d, $workspace->id);
        }

        return Ui::done('บันทึก '.$workspace->name.' แล้ว');
    }

    public function active(Request $request, Workspace $workspace)
    {
        $on = $request->boolean('on');
        if (! $on && ! Workspace::where('is_active', true)->whereKeyNot($workspace->id)->exists()) {
            return Ui::fail('ต้องมีพื้นที่ทำงานที่เปิดใช้งานอย่างน้อย 1 พื้นที่');
        }
        $workspace->update(['is_active' => $on]);
        $this->audit->log('workspace.active', ($on ? 'เปิด' : 'ปิด').'ใช้งานพื้นที่ '.$workspace->name, [], $workspace->id);

        return Ui::done(($on ? 'เปิด' : 'ปิด').'ใช้งาน '.$workspace->name.' แล้ว', undo: route('settings.workspaces.active', [$workspace, 'on' => $on ? 0 : 1]));
    }

    private function rules(Request $request, ?Workspace $w = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        return $request->validate([
            'code' => ['required', 'regex:/^[A-Z0-9]{1,6}$/', Rule::unique('workspaces', 'code')->ignore($w)],
            'name' => ['required', 'string', 'max:120'],
            'about' => ['nullable', 'string', 'max:300'],
        ], ['code.regex' => 'ใช้ตัวอังกฤษหรือตัวเลข ไม่เกิน 6 ตัว', 'code.unique' => 'รหัสนี้มีพื้นที่อื่นใช้แล้ว'], ['code' => 'รหัส', 'name' => 'ชื่อพื้นที่ทำงาน']);
    }
}
