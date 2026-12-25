<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** v0.2.0 แคตตาล็อกและลีด ทุกตารางมี workspace_id รันซ้ำได้เมื่อโฮสต์ตัดการทำงานกลางทาง */
return new class extends Migration
{
    public function up(): void
    {
        $make = fn (string $name, \Closure $do) => Schema::hasTable($name) ?: Schema::create($name, $do);
        foreach (['industries', 'tags', 'product_categories'] as $name) {
            $make($name, function (Blueprint $t) {
                $t->id();
                $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
                $t->string('name', 80);
                $t->timestamps();
                $t->unique(['workspace_id', 'name']);
            });
        }
        $make('vendors', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->string('name', 160);
            $t->string('about', 500)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['workspace_id', 'name']);
        });
        $make('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->foreignId('vendor_id')->constrained()->restrictOnDelete();
            $t->foreignId('product_category_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 160);
            $t->string('provider', 160)->nullable();
            $t->string('price_text', 120)->nullable();
            $t->text('detail')->nullable();
            $t->text('fit')->nullable();
            $t->text('note')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
            $t->index(['workspace_id', 'vendor_id']);
        });
        $make('leads', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->string('company', 160);
            $t->string('company_key', 160);
            $t->foreignId('industry_id')->nullable()->constrained()->nullOnDelete();
            $t->string('website', 190)->nullable();
            $t->string('domain', 120)->nullable();
            $t->string('phone', 30)->nullable();
            $t->string('phone_key', 20)->nullable();
            $t->text('about')->nullable();
            $t->string('current_system', 500)->nullable();
            $t->string('source', 20)->nullable();
            $t->string('source_note', 200)->nullable();
            $t->string('status', 12)->default('new');
            $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $t->text('note')->nullable();
            $t->string('opener', 500)->nullable();
            $t->text('questions')->nullable();
            $t->unsignedTinyInteger('ready')->default(0);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['workspace_id', 'company_key']);
            $t->index(['workspace_id', 'domain']);
            $t->index(['workspace_id', 'phone_key']);
            $t->index(['workspace_id', 'owner_id']);
            $t->index(['workspace_id', 'ready']);
        });
        $make('contacts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $t->string('name', 120);
            $t->string('title', 120)->nullable();
            $t->string('role', 12)->nullable();
            $t->string('phone', 30)->nullable();
            $t->string('phone_key', 20)->nullable();
            $t->string('email', 120)->nullable();
            $t->string('origin', 200)->nullable(); // ได้ข้อมูลคนนี้มาจากไหน
            $t->boolean('is_main')->default(false);
            $t->timestamps();
            $t->index(['workspace_id', 'phone_key']);
            $t->index(['workspace_id', 'email']);
        });
        $make('lead_tag', function (Blueprint $t) {
            $t->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $t->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $t->primary(['lead_id', 'tag_id']);
        });
        $make('lead_product', function (Blueprint $t) {
            $t->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->primary(['lead_id', 'product_id']);
        });
        if (! Schema::hasColumn('audit_logs', 'subject')) {
            Schema::table('audit_logs', fn (Blueprint $t) => $t->string('subject', 40)->nullable()->index()); // เช่น lead:12
        }
        // ระบบที่ติดตั้งไว้แล้ว: ใส่สิทธิ์ใหม่ให้บทบาทเดิม ติดตั้งใหม่ยังไม่มีบทบาท BaseSeeder ใส่ให้
        foreach (['manager' => ['lead_edit', 'lead_manage', 'catalog_manage'], 'sales' => ['lead_edit']] as $key => $perms) {
            if ($id = DB::table('roles')->where('key', $key)->value('id')) {
                DB::table('role_permissions')->insertOrIgnore(array_map(fn ($p) => ['role_id' => $id, 'permission' => $p], $perms));
            }
        }
    }

    public function down(): void
    {
        foreach (['lead_product', 'lead_tag', 'contacts', 'leads', 'products', 'vendors', 'product_categories', 'tags', 'industries'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('audit_logs', fn (Blueprint $t) => $t->dropColumn('subject'));
        DB::table('role_permissions')->whereIn('permission', ['lead_edit', 'lead_manage', 'catalog_manage'])->delete();
    }
};
