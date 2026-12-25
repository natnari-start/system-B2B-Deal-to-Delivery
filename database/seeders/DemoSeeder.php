<?php

namespace Database\Seeders;

use App\Models\Invitation;
use App\Models\Role;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Seeder;

/** ข้อมูลตัวอย่าง เครื่องพัฒนาใช้รหัส demo1234 ตัวติดตั้งสุ่มรหัสให้ อีเมลใช้โดเมน example.com ที่ไม่มีคนรับจริง */
class DemoSeeder extends Seeder
{
    /** อีเมลย่อ => [ชื่อ, รหัสพื้นที่ => บทบาท] nida อยู่ 2 พื้นที่คนละบทบาท */
    public const STAFF = [
        'manager' => ['พิมพ์ลดา ผู้จัดการ', ['MAIN' => 'manager']],
        'sales' => ['ณัฐพล เซลส์', ['MAIN' => 'sales']],
        'nida' => ['นิดา สองทีม', ['MAIN' => 'sales', 'NORTH' => 'manager']],
        'north' => ['กันตา เซลส์เหนือ', ['NORTH' => 'sales']],
        'support' => ['ชาญ สนับสนุน', ['MAIN' => 'support']],
    ];

    /** @return array<int, string> */
    public static function emails(): array
    {
        return array_map(fn ($k) => $k.'@example.com', array_keys(self::STAFF));
    }

    public function run(): void
    {
        $this->call(BaseSeeder::class);
        Workspace::where('code', 'MAIN')->update(['about' => 'ทีมขายกรุงเทพและปริมณฑล']);
        Workspace::firstOrCreate(['code' => 'NORTH'], ['name' => 'ทีมขายภาคเหนือ', 'about' => 'เชียงใหม่ ลำพูน ลำปาง', 'is_active' => true]);
        $ws = Workspace::pluck('id', 'code');
        $role = Role::pluck('id', 'key');
        $pass = config('dealone.demo_password') ?: 'demo1234';
        User::firstOrCreate(['email' => 'owner@example.com'], ['name' => 'เจ้าของระบบ ตัวอย่าง', 'password' => $pass, 'is_owner' => true]);
        foreach (self::STAFF as $k => [$name, $in]) {
            $u = User::firstOrCreate(['email' => $k.'@example.com'], ['name' => $name, 'password' => $pass]);
            $u->workspaces()->sync(collect($in)->mapWithKeys(fn ($r, $c) => [$ws[$c] => ['role_id' => $role[$r]]])->all());
        }
        $this->call(SalesSeeder::class);
        // เทสต์นับจำนวนจากชุดหลัก ชุดประวัติย้อนหลังมีเทสต์ของตัวเอง
        if (! app()->runningUnitTests()) {
            $this->call(HistorySeeder::class);
        }
        if (! Invitation::exists()) {
            (new Invitation(['workspace_id' => $ws['MAIN'], 'role_id' => $role['sales'], 'email' => 'new-sales@example.com']))->issue();
        }
    }
}
