<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', fn (Blueprint $table) => $table->json('performance_settings')->nullable());
        Schema::table('procurements', fn (Blueprint $table) => $table->json('performance_review')->nullable());
    }

    public function down(): void
    {
        Schema::table('procurements', fn (Blueprint $table) => $table->dropColumn('performance_review'));
        Schema::table('vendors', fn (Blueprint $table) => $table->dropColumn('performance_settings'));
    }
};
