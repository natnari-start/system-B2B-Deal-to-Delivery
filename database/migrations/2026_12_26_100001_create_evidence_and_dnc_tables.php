<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** v0.3.0 หลักฐานและห้ามติดต่อ รันซ้ำได้เมื่อโฮสต์ตัดการทำงานกลางทาง */
return new class extends Migration
{
    public function up(): void
    {
        $make = fn (string $name, \Closure $do) => Schema::hasTable($name) ?: Schema::create($name, $do);
        $make('sources', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 10); // web doc other
            $t->string('title', 200);
            $t->string('url', 500)->nullable();
            $t->date('seen_on');
            $t->text('body')->nullable();
            $t->string('file_path', 120)->nullable();
            $t->string('file_name', 160)->nullable();
            $t->string('status', 10)->default('draft'); // draft ok dropped
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('decided_at')->nullable();
            $t->string('decided_note', 300)->nullable();
            $t->timestamps();
            $t->index(['lead_id', 'status']);
        });
        $make('facts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 10); // customer source guess
            $t->text('text');
            $t->foreignId('source_id')->nullable()->constrained()->nullOnDelete();
            $t->string('said_by', 160)->nullable();
            $t->string('said_via', 10)->nullable();
            $t->date('happened_on')->nullable();
            $t->foreignId('replaces_id')->nullable()->constrained('facts')->nullOnDelete();
            $t->timestamp('ended_at')->nullable();
            $t->string('ended_note', 300)->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['lead_id', 'ended_at']);
        });
        $make('dnc_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $t->string('scope', 8); // lead contact manual
            $t->string('label', 200);
            $t->string('reason', 10);
            $t->string('note', 500)->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('created_name', 120)->nullable();
            $t->foreignId('lifted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('lifted_name', 120)->nullable();
            $t->timestamp('lifted_at')->nullable();
            $t->string('lift_reason', 500)->nullable();
            $t->string('lift_proof', 500)->nullable();
            $t->timestamps();
            $t->index(['workspace_id', 'lifted_at']);
        });
        // เก็บเป็นค่าที่ย้อนกลับไม่ได้ จึงจับเบอร์เดิมได้แม้ลบผู้ติดต่อไปแล้ว
        $make('dnc_keys', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->foreignId('dnc_event_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 8); // phone email domain name
            $t->char('hash', 64);
            $t->unique(['dnc_event_id', 'kind', 'hash']);
            $t->index(['workspace_id', 'hash']);
        });
        if (! Schema::hasColumn('leads', 'dnc_at')) {
            Schema::table('leads', fn (Blueprint $t) => $t->timestamp('dnc_at')->nullable()->index());
        }
        foreach (['is_blocked' => fn ($t) => $t->boolean('is_blocked')->default(false), 'got_from' => fn ($t) => $t->string('got_from', 8)->default('other'), 'got_on' => fn ($t) => $t->date('got_on')->nullable(),
            'informed_on' => fn ($t) => $t->date('informed_on')->nullable(), 'informed_via' => fn ($t) => $t->string('informed_via', 10)->nullable()] as $col => $do) {
            if (! Schema::hasColumn('contacts', $col)) {
                Schema::table('contacts', $do);
            }
        }
        // ผู้ติดต่อเดิมถือว่ามาจากแหล่งอื่น เพื่อไม่ให้ตกหล่นการแจ้ง แก้ทีละคนได้
        DB::table('contacts')->whereNull('got_on')->update(['got_on' => DB::raw('date(created_at)')]);
    }

    public function down(): void
    {
        Schema::table('contacts', fn (Blueprint $t) => $t->dropColumn(['is_blocked', 'got_from', 'got_on', 'informed_on', 'informed_via']));
        Schema::table('leads', function (Blueprint $t) {
            $t->dropIndex(['dnc_at']);
            $t->dropColumn('dnc_at');
        });
        foreach (['dnc_keys', 'dnc_events', 'facts', 'sources'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
