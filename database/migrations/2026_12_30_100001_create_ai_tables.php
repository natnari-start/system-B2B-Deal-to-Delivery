<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** v0.7.0 AI ผลทุกครั้งเก็บพร้อมหลักฐานที่ใช้ ข้อความที่ส่งออกตัดชื่อ เบอร์ และอีเมลแล้ว ลบเองหลัง 90 วัน */
return new class extends Migration
{
    public function up(): void
    {
        $make = fn (string $name, \Closure $do) => Schema::hasTable($name) ?: Schema::create($name, $do);
        $make('ai_runs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $t->foreignId('deal_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('email_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('job', 10); // brief notes mail deal
            $t->string('status', 10)->default('queued'); // queued running done failed
            $t->string('model', 120);
            $t->char('hash', 64); // หลักฐานชุดเดิมได้ผลเดิม ไม่เรียกซ้ำ
            $t->unsignedInteger('playbook_no')->nullable();
            $t->mediumText('sent')->nullable();
            $t->text('names')->nullable(); // ป้ายแทนชื่อ => ผู้ติดต่อ ไม่เก็บชื่อซ้ำ
            $t->mediumText('result')->nullable();
            $t->string('error', 300)->nullable();
            $t->unsignedInteger('tokens_in')->default(0);
            $t->unsignedInteger('tokens_out')->default(0);
            $t->unsignedBigInteger('cost')->default(0); // ล้านส่วนของดอลลาร์
            $t->string('verdict', 5)->nullable(); // used bad
            $t->foreignId('verdict_by')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('started_at')->nullable();
            $t->dateTime('finished_at')->nullable();
            $t->timestamps();
            $t->index(['workspace_id', 'job', 'hash']);
            $t->index(['deal_id', 'status']);
            $t->index(['status', 'created_at']);
        });
        $make('ai_run_facts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ai_run_id')->constrained()->cascadeOnDelete();
            $t->string('ref', 8);
            $t->string('type', 8); // fact source call task email note plan line
            $t->unsignedBigInteger('item_id');
            $t->string('label', 160);
            $t->boolean('used')->default(false); // คำตอบอ้างชิ้นนี้
            $t->unique(['ai_run_id', 'ref']);
        });
        if (! Schema::hasColumn('deal_plans', 'ai_run_id')) {
            Schema::table('deal_plans', fn (Blueprint $t) => $t->unsignedBigInteger('ai_run_id')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('deal_plans', fn (Blueprint $t) => $t->dropColumn('ai_run_id'));
        Schema::dropIfExists('ai_run_facts');
        Schema::dropIfExists('ai_runs');
    }
};
