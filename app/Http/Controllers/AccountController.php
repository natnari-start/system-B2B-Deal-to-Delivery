<?php

namespace App\Http\Controllers;

use App\Services\Audit;
use App\Services\CalendarFeed;
use App\Services\WorkspaceContext;
use App\Support\Permissions;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** บัญชีของฉัน: ข้อมูลติดต่อและรหัสผ่านของตัวเอง */
class AccountController extends Controller
{
    public function __construct(private Audit $audit) {}

    public function show(Request $request, WorkspaceContext $ctx): View
    {
        $u = $request->user();

        return view('account.show', [
            'u' => $u, 'spaces' => $ctx->allowed(), 'cal' => CalendarFeed::url($u),
            'can' => array_filter(Permissions::ALL, fn ($k) => $u->can($k), ARRAY_FILTER_USE_KEY),
        ]);
    }

    public function update(Request $request)
    {
        $u = $request->user();
        $old = $u->getOriginal();
        $u->update($request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
        ]));
        if ($d = $this->audit->diff($u, $old)) {
            $this->audit->log('user.update', 'แก้ข้อมูลบัญชีของตัวเอง', $d);
        }

        return Ui::done('บันทึกข้อมูลแล้ว');
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'confirmed', Password::min(8)],
        ]);
        $u = $request->user();
        if (! Hash::check($data['current_password'], $u->password)) {
            throw ValidationException::withMessages(['current_password' => 'รหัสผ่านปัจจุบันไม่ถูกต้อง']);
        }
        if (Hash::check($data['new_password'], $u->password)) {
            throw ValidationException::withMessages(['new_password' => 'รหัสผ่านใหม่ต้องไม่ซ้ำกับรหัสเดิม']);
        }
        $first = $u->must_change_password;
        Auth::logoutOtherDevices($data['current_password']);
        $u->update(['password' => $data['new_password'], 'must_change_password' => false]);
        Auth::login($u); // ผูก session นี้กับรหัสใหม่ เครื่องอื่นหลุดเอง
        $this->audit->log('user.password', 'เปลี่ยนรหัสผ่านของตัวเอง');

        return Ui::done('เปลี่ยนรหัสผ่านแล้ว เครื่องอื่นต้องเข้าสู่ระบบใหม่', to: $first ? route('home') : null);
    }
}
