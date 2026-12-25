<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Setting;
use App\Models\Workspace;
use App\Support\Permissions;
use Illuminate\Database\Seeder;

/** ค่าตั้งต้นที่ทุกระบบต้องมี รันซ้ำได้ ไม่ทับสิทธิ์หรือค่าที่แก้ไว้แล้ว */
class BaseSeeder extends Seeder
{
    public function run(): void
    {
        $sort = 0;
        foreach (Permissions::ROLES as $key => [$label, $perms]) {
            $role = Role::firstOrCreate(['key' => $key], ['label' => $label, 'sort' => ++$sort]);
            if ($role->wasRecentlyCreated && $perms) {
                $role->syncPermissions($perms);
            }
        }
        if (! Workspace::exists()) {
            Workspace::create(['code' => 'MAIN', 'name' => 'ทีมขายหลัก', 'is_active' => true]);
        }
        Setting::firstOrCreate(['key' => 'org.name'], ['value' => 'องค์กรของฉัน']);
    }
}
