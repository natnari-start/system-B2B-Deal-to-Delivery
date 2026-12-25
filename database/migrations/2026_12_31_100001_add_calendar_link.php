<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** ลิงก์ปฏิทินส่วนตัว: ics_key เข้ารหัสไว้แสดงซ้ำ ics_hash ใช้ค้นหา */
return new class extends Migration
{
    public function up(): void
    {
        Schema::hasColumn('users', 'ics_key') ?: Schema::table('users', fn (Blueprint $t) => $t->text('ics_key')->nullable());
        Schema::hasColumn('users', 'ics_hash') ?: Schema::table('users', fn (Blueprint $t) => $t->char('ics_hash', 64)->nullable()->unique());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropUnique(['ics_hash']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['ics_key', 'ics_hash']));
    }
};
