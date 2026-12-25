<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** หน้าเว็บแคตตาล็อก สินค้าเดิมทุกตัวยังไม่ขึ้นเว็บจนกว่าจะกดเปิดเอง */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['on_web' => fn ($t) => $t->boolean('on_web')->default(false)->index(), 'web_pin' => fn ($t) => $t->boolean('web_pin')->default(false), 'web_teaser' => fn ($t) => $t->string('web_teaser', 200)->nullable(), 'web_points' => fn ($t) => $t->text('web_points')->nullable()] as $col => $do) {
            Schema::hasColumn('products', $col) ?: Schema::table('products', $do);
        }
        $make = fn (string $name, \Closure $do) => Schema::hasTable($name) ?: Schema::create($name, $do);
        $make('product_photos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('path', 120);
            $t->string('thumb', 120);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
        $make('product_stats', function (Blueprint $t) {
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->date('day');
            $t->unsignedInteger('views')->default(0);
            $t->unsignedInteger('asks')->default(0);
            $t->primary(['product_id', 'day']);
        });
        $make('web_inquiries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->foreignId('lead_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            // สิ่งที่กรอกมาจริง ลบผู้ติดต่อแล้วล้างชื่อ เบอร์ และอีเมลตาม
            $t->string('company', 160);
            $t->string('name', 120)->nullable();
            $t->string('phone', 30)->nullable();
            $t->string('email', 120)->nullable();
            $t->text('message')->nullable();
            $t->boolean('mail_ok')->default(false);
            $t->dateTime('consent_at');
            $t->text('consent_text'); // ข้อความที่ลูกค้าเห็นตอนติ๊ก
            $t->boolean('was_blocked')->default(false); // เคยขอไม่ให้ติดต่อ แล้วส่งฟอร์มมาเอง
            $t->boolean('new_lead')->default(false);
            $t->char('dup_key', 64)->unique();
            $t->dateTime('done_at')->nullable();
            $t->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $t->boolean('is_spam')->default(false);
            $t->timestamps();
            $t->index(['workspace_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['web_inquiries', 'product_stats', 'product_photos'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('products', fn (Blueprint $t) => $t->dropIndex(['on_web']));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['on_web', 'web_pin', 'web_teaser', 'web_points']));
    }
};
