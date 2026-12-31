<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('lead_kind', 16)->default('company');
            $table->string('facebook_post_url', 500)->nullable();
            $table->string('facebook_profile_url', 500)->nullable();
            $table->string('line_contact', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn(['lead_kind', 'facebook_post_url', 'facebook_profile_url', 'line_contact']);
        });
    }
};
