<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** ตารางแกนระบบ ทุกคำสั่งเช็กก่อนสร้าง รันซ้ำได้เมื่อโฮสต์ตัดการทำงานกลางทาง (MySQL ไม่ย้อน DDL) */
return new class extends Migration
{
    public function up(): void
    {
        $this->make('roles', function (Blueprint $t) {
            $t->id();
            $t->string('key', 30)->unique();
            $t->string('label', 60);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
        $this->make('role_permissions', function (Blueprint $t) {
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->string('permission', 40);
            $t->primary(['role_id', 'permission']);
        });
        $this->make('workspaces', function (Blueprint $t) {
            $t->id();
            $t->string('code', 6)->unique();
            $t->string('name', 120);
            $t->string('about', 300)->nullable();
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
        });
        $this->make('users', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('email', 120)->unique();
            $t->string('phone', 20)->nullable();
            $t->string('password');
            $t->boolean('is_owner')->default(false)->index();
            $t->boolean('is_active')->default(true)->index();
            $t->boolean('must_change_password')->default(false);
            $t->foreignId('last_workspace_id')->nullable()->constrained('workspaces')->nullOnDelete();
            $t->text('notify_off')->nullable();
            $t->timestamp('last_login_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });
        $this->make('workspace_user', function (Blueprint $t) {
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('role_id')->constrained()->restrictOnDelete();
            $t->primary(['workspace_id', 'user_id']);
        });
        $this->make('invitations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->foreignId('role_id')->constrained()->restrictOnDelete();
            $t->string('email', 120);
            $t->char('token_hash', 64)->unique();
            $t->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('expires_at');
            $t->dateTime('accepted_at')->nullable();
            $t->dateTime('cancelled_at')->nullable();
            $t->timestamps();
            $t->index(['workspace_id', 'email']);
        });
        $this->make('password_reset_tokens', function (Blueprint $t) {
            $t->string('email', 120)->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });
        $this->make('settings', function (Blueprint $t) {
            $t->string('key', 80)->primary();
            $t->text('value')->nullable();
            $t->timestamps();
        });
        $this->make('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('user_name', 120)->nullable();
            $t->foreignId('workspace_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 60)->index();
            $t->string('description', 500);
            $t->json('changes')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->nullable()->index();
        });
        $this->make('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        foreach (['sessions', 'audit_logs', 'settings', 'password_reset_tokens', 'invitations', 'workspace_user', 'users', 'workspaces', 'role_permissions', 'roles'] as $t) {
            Schema::dropIfExists($t);
        }
    }

    private function make(string $table, Closure $define): void
    {
        if (! Schema::hasTable($table)) {
            Schema::create($table, $define);
        }
    }
};
