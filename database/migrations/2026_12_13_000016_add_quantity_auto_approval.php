<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('procurement_settings', function (Blueprint $table) {
            $table->boolean('qty_auto_approve')->default(false);
            $table->unsignedTinyInteger('qty_auto_max_percent')->default(10);
            $table->unsignedInteger('qty_auto_max_units')->default(0);
        });
        Schema::table('procurement_changes', function (Blueprint $table) {
            $table->boolean('auto_approved')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('procurement_changes', fn (Blueprint $table) => $table->dropColumn('auto_approved'));
        Schema::table('procurement_settings', fn (Blueprint $table) => $table->dropColumn(['qty_auto_approve', 'qty_auto_max_percent', 'qty_auto_max_units']));
    }
};
