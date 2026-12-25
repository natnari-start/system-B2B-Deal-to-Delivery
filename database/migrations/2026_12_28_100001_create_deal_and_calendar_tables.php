<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** v0.5.0 ดีลและปฏิทิน รันซ้ำได้เมื่อโฮสต์ตัดการทำงานกลางทาง เงินเก็บเป็นสตางค์ */
return new class extends Migration
{
    public function up(): void
    {
        $make = fn (string $name, \Closure $do) => Schema::hasTable($name) ?: Schema::create($name, $do);
        $make('deals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $t->string('name', 160);
            $t->unsignedBigInteger('value')->nullable();
            $t->unsignedTinyInteger('stage')->default(1);
            $t->dateTime('stage_at');
            $t->string('status', 8)->default('open'); // open paused lost
            $t->date('paused_until')->nullable();
            $t->string('lost_reason', 10)->nullable();
            $t->string('status_note', 500)->nullable();
            $t->string('close_ref', 120)->nullable();
            $t->date('closed_on')->nullable();
            $t->date('delivered_on')->nullable();
            $t->string('received_by', 160)->nullable();
            // ค่าจากแผนฉบับล่าสุด เก็บซ้ำไว้ให้กรองเร็ว
            $t->unsignedInteger('plan_no')->default(0);
            $t->string('blocker', 10)->nullable();
            $t->string('next_step', 300)->nullable();
            $t->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('review_at')->nullable();
            $t->unsignedTinyInteger('ready')->default(0);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['workspace_id', 'status', 'stage']);
        });
        $make('deal_product', function (Blueprint $t) {
            $t->foreignId('deal_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->primary(['deal_id', 'product_id']);
        });
        $make('deal_plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('deal_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('no');
            $t->string('blocker', 10)->nullable();
            $t->text('approach')->nullable();
            $t->string('next_step', 300)->nullable();
            $t->string('next_type', 10)->nullable();
            $t->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('review_at')->nullable();
            $t->text('note')->nullable();
            $t->json('checks')->nullable(); // ความพร้อม ณ ตอนบันทึก
            $t->unsignedTinyInteger('stage');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('created_at')->nullable();
            $t->unique(['deal_id', 'no']); // สองแท็บบันทึกพร้อมกันสำเร็จแท็บเดียว
        });
        $make('deal_checks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('deal_id')->constrained()->cascadeOnDelete();
            $t->string('item', 10);
            $t->string('state', 8); // none guess waiting ok
            $t->string('text', 500)->nullable();
            $t->foreignId('fact_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->unique(['deal_id', 'item']);
        });
        $make('deal_stage_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('deal_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('from_stage');
            $t->unsignedTinyInteger('to_stage');
            $t->string('event', 8); // open move back pause resume lost reopen
            $t->text('proof')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('created_at')->nullable();
        });
        $make('deal_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('deal_id')->constrained()->cascadeOnDelete();
            $t->string('label', 120);
            $t->unsignedBigInteger('amount');
            $t->unsignedBigInteger('paid')->default(0);
            $t->date('due_on')->nullable()->index();
            $t->timestamps();
        });
        $make('deal_receipts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('deal_payment_id')->constrained()->cascadeOnDelete();
            $t->uuid('request_id')->unique();
            $t->unsignedBigInteger('amount');
            $t->date('paid_on');
            $t->string('method', 10);
            $t->string('ref', 120)->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('voided_at')->nullable();
            $t->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('void_note', 300)->nullable();
            $t->timestamps();
        });
        $make('activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->foreignId('lead_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('deal_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('type', 10);
            $t->string('title', 300);
            $t->dateTime('starts_at');
            $t->boolean('has_time')->default(false);
            $t->string('kind', 6)->default('team'); // team agreed
            $t->string('status', 9)->default('planned'); // planned doing done cancelled
            $t->text('note')->nullable();
            $t->string('origin', 10)->nullable(); // follow plan pause close deliver ใช้หางานเดิมที่ระบบสร้างให้
            $t->dateTime('actual_at')->nullable();
            $t->text('outcome')->nullable();
            $t->string('cancel_note', 300)->nullable();
            $t->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['workspace_id', 'status', 'starts_at']);
            $t->index(['assignee_id', 'status', 'starts_at']);
        });
        $make('activity_moves', function (Blueprint $t) {
            $t->id();
            $t->foreignId('activity_id')->constrained()->cascadeOnDelete();
            $t->dateTime('from_at');
            $t->dateTime('to_at');
            $t->string('reason', 300);
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('created_at')->nullable();
        });
        if (! Schema::hasColumn('leads', 'contract_ok')) {
            Schema::table('leads', fn (Blueprint $t) => $t->boolean('contract_ok')->default(false));
        }
        // วันติดตามที่ค้างจากรุ่นก่อน กลายเป็นงานในปฏิทิน
        foreach (DB::table('leads')->whereNotNull('follow_on')->whereNull('dnc_at')->whereNull('deleted_at')->whereIn('status', ['new', 'talking', 'paused'])->get() as $l) {
            if (! DB::table('activities')->where('lead_id', $l->id)->where('origin', 'follow')->exists()) {
                DB::table('activities')->insert(['workspace_id' => $l->workspace_id, 'lead_id' => $l->id, 'assignee_id' => $l->owner_id, 'type' => 'call', 'title' => $l->next_step ?: 'ติดตามผล', 'starts_at' => substr($l->follow_on, 0, 10).' 00:00:00', 'has_time' => false,
                    'kind' => $l->follow_kind ?: 'team', 'status' => 'planned', 'origin' => 'follow', 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('leads', fn (Blueprint $t) => $t->dropColumn('contract_ok'));
        foreach (['activity_moves', 'activities', 'deal_receipts', 'deal_payments', 'deal_stage_logs', 'deal_checks', 'deal_plans', 'deal_product', 'deals'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
