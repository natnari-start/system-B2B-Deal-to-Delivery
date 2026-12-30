<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('commission_company', 32)->nullable();
            $table->string('commission_type', 16)->nullable();
            $table->decimal('commission_value', 12, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn(['commission_company', 'commission_type', 'commission_value']);
        });
    }
};
