<?php

namespace App\Models;

use App\Support\Permissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Role extends Model
{
    protected $fillable = ['key', 'label', 'sort'];

    private ?array $perms = null;

    /** @return array<int, string> */
    public function permissions(): array
    {
        return $this->perms ??= DB::table('role_permissions')->where('role_id', $this->id)->pluck('permission')->all();
    }

    public function allows(string $permission): bool
    {
        return $this->key === 'owner' || in_array($permission, $this->permissions(), true);
    }

    public function syncPermissions(array $keys): void
    {
        $keys = array_values(array_intersect(array_keys(Permissions::ALL), $keys));
        DB::transaction(function () use ($keys) {
            DB::table('role_permissions')->where('role_id', $this->id)->delete();
            DB::table('role_permissions')->insert(array_map(fn ($k) => ['role_id' => $this->id, 'permission' => $k], $keys));
        });
        $this->perms = $keys;
    }
}
