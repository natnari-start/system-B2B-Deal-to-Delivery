<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Audit;
use App\Services\Email\Letters;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password as Broker;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** บัญชีทุกคนในระบบ เฉพาะเจ้าของระบบ เพิ่มคนใหม่ทำที่หน้าทีมและคำเชิญ */
class UserController extends Controller
{
    public function __construct(private Audit $audit) {}

    public function index(): View
    {
        $q = Ui::q('q');
        $rows = Ui::sort(User::with('workspaces'), ['name' => 'name', 'login' => 'last_login_at'], 'id', 'asc')
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('name', 'like', Ui::like($q))->orWhere('email', 'like', Ui::like($q))->orWhere('phone', 'like', Ui::like($q))))
            ->when(ctype_digit(Ui::q('ws')), fn ($x) => $x->whereHas('workspaces', fn ($y) => $y->whereKey((int) Ui::q('ws'))))
            ->when(Ui::q('k') === 'off', fn ($x) => $x->where('is_active', false))
            ->when(Ui::q('k') === 'owner', fn ($x) => $x->where('is_owner', true))
            ->when(Ui::q('k') === 'none', fn ($x) => $x->where('is_owner', false)->whereDoesntHave('workspaces'))
            ->paginate(Ui::perPage());
        $sum = User::query()->toBase()->selectRaw('count(*) n, sum(case when is_active then 0 else 1 end) x, sum(case when is_owner then 1 else 0 end) o')->first();

        return view('settings.users', ['rows' => $rows, 'sum' => $sum, 'none' => User::where('is_owner', false)->whereDoesntHave('workspaces')->count(), 'spaces' => Workspace::orderBy('code')->pluck('name', 'id')->all()]);
    }

    public function panel(User $user): View
    {
        return view('settings.users-panel', ['u' => $user->load('workspaces')]);
    }

    public function update(Request $request, User $user)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'is_owner' => ['required', 'boolean'],
        ], ['email.unique' => 'อีเมลนี้มีบัญชีอื่นใช้แล้ว']);
        if ($user->isLastOwner() && ! $request->boolean('is_owner')) {
            throw ValidationException::withMessages(['is_owner' => 'ต้องมีเจ้าของระบบที่ใช้งานได้อย่างน้อย 1 คน']);
        }
        $old = $user->getOriginal();
        DB::transaction(function () use ($user, $data) {
            // ลิงก์ตั้งรหัสที่ส่งไปอีเมลเดิมต้องใช้ไม่ได้
            Broker::deleteToken($user);
            $user->update($data);
        });
        if ($diff = $this->audit->diff($user, $old)) {
            $this->audit->log('user.update', 'แก้ไขบัญชี '.$user->name, $diff);
        }

        return Ui::done('บันทึก '.$user->name.' แล้ว');
    }

    /** ลิงก์ตั้งรหัสสำหรับคนที่ไม่ได้รับอีเมล */
    public function link(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return Ui::fail('เปลี่ยนรหัสของตัวเองที่เมนู บัญชีของฉัน');
        }
        if (! $user->is_active) {
            return Ui::fail('เปิดบัญชีนี้ก่อน แล้วค่อยออกลิงก์');
        }
        session()->flash('link', ['title' => 'ลิงก์ตั้งรหัสผ่านของ '.$user->name, 'url' => Letters::resetLink($user, Broker::createToken($user)), 'sent' => false, 'error' => null, 'note' => 'ใช้ได้ '.config('auth.passwords.users.expire').' นาที ส่งให้เจ้าตัวเท่านั้น']);
        $this->audit->log('user.password', 'ออกลิงก์ตั้งรหัสผ่านให้ '.$user->name);

        return Ui::done('สร้างลิงก์แล้ว คัดลอกส่งให้เจ้าตัว', to: route('settings.users.index'));
    }

    public function active(Request $request, User $user)
    {
        $on = $request->boolean('on');
        if (! $on && $user->is($request->user())) {
            return Ui::fail('ปิดบัญชีที่กำลังใช้อยู่ไม่ได้');
        }
        if (! $on && $user->isLastOwner()) {
            return Ui::fail('ต้องมีเจ้าของระบบที่ใช้งานได้อย่างน้อย 1 คน');
        }
        $user->update(['is_active' => $on]);
        $this->audit->log('user.active', ($on ? 'เปิด' : 'ปิด').'บัญชี '.$user->name);

        return Ui::done(($on ? 'เปิด' : 'ปิด').'บัญชี '.$user->name.' แล้ว', undo: route('settings.users.active', [$user, 'on' => $on ? 0 : 1]));
    }
}
