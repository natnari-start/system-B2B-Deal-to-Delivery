<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** กระดิ่ง ปลายทาง LINE และ Telegram คิวข้อความ และเครื่องหมายกันแจ้งซ้ำ */
return new class extends Migration
{
    public function up(): void
    {
        $make = fn (string $name, \Closure $do) => Schema::hasTable($name) ?: Schema::create($name, $do);
        $make('notices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('topic', 12);
            $t->string('title', 200);
            $t->string('body', 500)->nullable();
            $t->string('url', 300)->nullable(); // path ในระบบ ย้ายโดเมนแล้วยังใช้ได้
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'read_at']);
            $t->index('created_at');
        });
        $make('notify_targets', function (Blueprint $t) {
            $t->id();
            $t->string('channel', 8); // line, telegram
            $t->string('address', 80);
            $t->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete(); // ว่าง = กลุ่ม
            $t->foreignId('workspace_id')->nullable()->constrained()->nullOnDelete(); // กลุ่มของพื้นที่ทำงาน ว่าง = ทุกพื้นที่
            $t->string('name', 150)->nullable();
            $t->boolean('is_active')->default(true);
            $t->string('last_error', 200)->nullable();
            $t->timestamps();
            $t->unique(['channel', 'address']);
        });
        $make('outbox_messages', function (Blueprint $t) {
            $t->id();
            $t->uuid('send_key')->unique(); // LINE ใช้กันส่งซ้ำเมื่อลองใหม่
            $t->foreignId('notify_target_id')->constrained()->cascadeOnDelete();
            $t->string('topic', 12);
            $t->text('body');
            $t->string('status', 8)->default('wait'); // wait, sent, failed
            $t->unsignedTinyInteger('tries')->default(0);
            $t->timestamp('next_at')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->string('error', 200)->nullable();
            $t->timestamps();
            $t->index(['status', 'next_at']);
        });
        $make('notify_marks', function (Blueprint $t) {
            $t->string('mark', 120)->primary();
            $t->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        foreach (['notify_marks', 'outbox_messages', 'notify_targets', 'notices'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
