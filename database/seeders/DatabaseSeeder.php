<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** เครื่องพัฒนาได้ข้อมูลตัวอย่าง เครื่องจริงได้เฉพาะค่าตั้งต้น */
    public function run(): void
    {
        $this->call(app()->environment('local', 'testing') ? DemoSeeder::class : BaseSeeder::class);
    }
}
