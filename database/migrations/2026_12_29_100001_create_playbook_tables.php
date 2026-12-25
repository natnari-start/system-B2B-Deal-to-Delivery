<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** v0.6.0 คู่มือขาย ฉบับที่ 0 คือร่าง ฉบับที่เผยแพร่แล้วแก้ไม่ได้ เนื้อหาตั้งต้นใส่ให้ตอนเปิดใช้ครั้งแรกของแต่ละพื้นที่ */
return new class extends Migration
{
    public function up(): void
    {
        $make = fn (string $name, \Closure $do) => Schema::hasTable($name) ?: Schema::create($name, $do);
        $make('playbook_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('no');
            $t->unsignedInteger('base_no')->nullable();
            $t->string('origin', 10); // system edit notion copy restore
            $t->string('note', 300)->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
            $t->unique(['workspace_id', 'no']); // ร่างมีได้ฉบับเดียว เลขฉบับไม่ซ้ำ
        });
        $make('playbook_sections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('playbook_version_id')->constrained()->cascadeOnDelete();
            $t->string('item', 10);
            $t->mediumText('body');
            $t->string('source_url', 500)->nullable();
            $t->unsignedInteger('rev')->default(1);
            $t->timestamps();
            $t->unique(['playbook_version_id', 'item']);
        });
        $make('playbook_blockers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('playbook_version_id')->constrained()->cascadeOnDelete();
            $t->string('item', 10);
            $t->text('approach');
            $t->text('questions')->nullable();
            $t->string('next_step', 300);
            $t->string('next_type', 10);
            $t->unsignedSmallInteger('days');
            $t->unsignedInteger('rev')->default(1);
            $t->timestamps();
            $t->unique(['playbook_version_id', 'item']);
        });
        if (! Schema::hasColumn('deal_plans', 'playbook_no')) {
            Schema::table('deal_plans', fn (Blueprint $t) => $t->unsignedInteger('playbook_no')->nullable());
        }
        if (! Schema::hasColumn('workspaces', 'playbook_links')) {
            Schema::table('workspaces', fn (Blueprint $t) => $t->text('playbook_links')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('deal_plans', fn (Blueprint $t) => $t->dropColumn('playbook_no'));
        Schema::table('workspaces', fn (Blueprint $t) => $t->dropColumn('playbook_links'));
        foreach (['playbook_blockers', 'playbook_sections', 'playbook_versions'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
