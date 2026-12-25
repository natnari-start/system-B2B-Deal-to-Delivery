<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** v0.4.0 สายโทรและอีเมล รันซ้ำได้เมื่อโฮสต์ตัดการทำงานกลางทาง */
return new class extends Migration
{
    public function up(): void
    {
        $make = fn (string $name, \Closure $do) => Schema::hasTable($name) ?: Schema::create($name, $do);
        $follow = function (Blueprint $t) {
            $t->string('next_step', 300)->nullable();
            $t->date('follow_on')->nullable();
            $t->string('follow_kind', 6)->nullable(); // team = ทีมวางแผนเอง agreed = ลูกค้าตกลงแล้ว
        };
        $void = function (Blueprint $t) {
            $t->timestamp('voided_at')->nullable();
            $t->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('void_note', 300)->nullable();
        };
        $make('calls', function (Blueprint $t) use ($follow, $void) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $t->string('contact_name', 120)->nullable(); // ชื่อ ณ วันที่โทร
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->uuid('request_id')->unique();
            $t->dateTime('called_at');
            $t->string('result', 10); // talked callback noanswer refused stop
            $t->text('note')->nullable();
            $t->text('promise')->nullable();
            $follow($t);
            $void($t);
            $t->timestamps();
            $t->index(['workspace_id', 'called_at']);
            $t->index(['lead_id', 'called_at']);
        });
        $make('call_product', function (Blueprint $t) {
            $t->id();
            $t->foreignId('call_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('interest', 8); // high some low none unasked
            $t->unique(['call_id', 'product_id']);
        });
        $make('emails', function (Blueprint $t) use ($follow, $void) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('call_id')->nullable()->constrained()->nullOnDelete();
            $t->string('to_name', 120)->nullable();
            $t->string('to_email', 120)->nullable();
            $t->string('subject', 200)->nullable();
            $t->text('body')->nullable();
            $follow($t);
            $t->string('status', 8)->default('draft'); // draft sending sent
            $t->string('sent_via', 6)->nullable(); // system self
            $t->dateTime('sent_at')->nullable();
            $t->timestamp('sending_at')->nullable();
            $t->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('error', 300)->nullable();
            $t->char('token', 48)->unique(); // ลิงก์ไม่รับการติดต่อ
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $void($t);
            $t->timestamps();
            $t->index(['workspace_id', 'status']);
            $t->index(['lead_id', 'sent_at']);
        });
        $make('email_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('email_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 5); // ready = ส่งไปกับฉบับนี้ todo = ยังต้องเตรียม
            $t->string('label', 200);
            $t->string('url', 500)->nullable();
            $t->string('file_path', 120)->nullable();
            $t->string('file_mime', 40)->nullable();
            $t->unsignedInteger('size')->default(0);
        });
        if (! Schema::hasColumn('facts', 'call_id')) {
            Schema::table('facts', fn (Blueprint $t) => $t->foreignId('call_id')->nullable()->constrained()->nullOnDelete());
        }
        foreach (['mail_ok' => fn ($t) => $t->string('mail_ok', 3)->nullable(), 'mail_ok_on' => fn ($t) => $t->date('mail_ok_on')->nullable()] as $col => $do) {
            Schema::hasColumn('contacts', $col) ?: Schema::table('contacts', $do);
        }
        foreach (['touched_at' => fn ($t) => $t->dateTime('touched_at')->nullable(), 'follow_on' => fn ($t) => $t->date('follow_on')->nullable()->index(), 'follow_kind' => fn ($t) => $t->string('follow_kind', 6)->nullable(), 'next_step' => fn ($t) => $t->string('next_step', 300)->nullable()] as $col => $do) {
            Schema::hasColumn('leads', $col) ?: Schema::table('leads', $do);
        }
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $t) {
            $t->dropIndex(['follow_on']);
            $t->dropColumn(['touched_at', 'follow_on', 'follow_kind', 'next_step']);
        });
        Schema::table('contacts', fn (Blueprint $t) => $t->dropColumn(['mail_ok', 'mail_ok_on']));
        Schema::table('facts', fn (Blueprint $t) => $t->dropConstrainedForeignId('call_id'));
        foreach (['email_items', 'emails', 'call_product', 'calls'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
