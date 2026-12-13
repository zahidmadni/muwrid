<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('procurement_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('interval_hours')->default(6);
            $table->unsignedInteger('max_reminders')->default(4);
            $table->unsignedInteger('escalate_after')->default(3);
            $table->string('window_start', 5)->default('00:00');
            $table->string('window_end', 5)->default('00:00');
            $table->unsignedInteger('expiry_hours')->default(48);
            $table->unsignedInteger('max_retries')->default(3);
            $table->unsignedInteger('retry_minutes')->default(5);
        });
        DB::table('procurement_settings')->insert(['id' => 1]);

        Schema::create('procurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->unique(['order_id', 'vendor_id']);
            $table->unsignedInteger('reminders')->default(0);
            $table->timestamp('last_notice_at')->nullable();
            $table->timestamp('escalated_at')->nullable();
            $table->timestamp('closed_at')->nullable()->index();
            $table->string('reason')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('procurement_notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procurement_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sequence');
            $table->unique(['procurement_id', 'sequence']);
            $table->string('state');
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('retry_at')->nullable()->index();
            $table->timestamps();
        });
        Schema::create('procurement_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notice_id')->constrained('procurement_notices')->cascadeOnDelete();
            $table->string('state');
            $table->string('message_id')->nullable()->index();
            $table->string('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['procurement_attempts', 'procurement_notices', 'procurements', 'procurement_settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
