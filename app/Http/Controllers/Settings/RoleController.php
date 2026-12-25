<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Services\Audit;
use App\Support\Permissions;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** เปิดปิดสิทธิ์ต่อบทบาท เจ้าของได้ทุกสิทธิ์เสมอ จึงไม่อยู่ในหน้านี้ */
class RoleController extends Controller
{
    public function index(): View
    {
        return view('settings.roles', ['roles' => $this->roles(), 'count' => DB::table('workspace_user')->selectRaw('role_id, count(distinct user_id) n')->groupBy('role_id')->pluck('n', 'role_id'), 'perms' => Permissions::ALL]);
    }

    public function update(Request $request, Audit $audit)
    {
        $input = $request->validate(['perm' => ['required', 'array'], 'perm.*' => ['array'], 'perm.*.*' => ['boolean']])['perm'];

        DB::transaction(function () use ($input, $audit) {
            foreach ($this->roles() as $role) {
                if (! isset($input[$role->key])) {
                    continue;
                }
                $old = $role->permissions();
                $role->syncPermissions(array_keys(array_filter($input[$role->key])));
                $label = fn (array $keys) => implode(', ', array_map(fn ($k) => Permissions::ALL[$k][0], array_values(array_intersect(array_keys(Permissions::ALL), $keys)))) ?: null;
                $add = array_diff($role->permissions(), $old);
                $cut = array_diff($old, $role->permissions());
                if ($add || $cut) {
                    $audit->log('role.update', 'แก้สิทธิ์ของ'.$role->label, array_filter([
                        'granted' => $add ? ['old' => null, 'new' => $label($add)] : null,
                        'revoked' => $cut ? ['old' => $label($cut), 'new' => null] : null,
                    ]));
                }
            }
        });

        return Ui::done('บันทึกสิทธิ์แล้ว มีผลทันที');
    }

    private function roles()
    {
        return Role::where('key', '!=', 'owner')->orderBy('sort')->get();
    }
}
