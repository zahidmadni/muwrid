<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pickup_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pickup_task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 24);
            $table->string('from_status', 24)->nullable();
            $table->string('to_status', 24)->nullable();
            $table->string('reason', 32)->nullable();
            $table->text('note')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
            $table->index(['pickup_task_id', 'id']);
        });
        Schema::table('pickup_tasks', function (Blueprint $table) {
            $table->timestamp('reassign_requested_at')->nullable();
            $table->string('exception_reason', 32)->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pickup_tasks', function (Blueprint $table) {
            $table->dropColumn(['reassign_requested_at', 'exception_reason', 'picked_up_at', 'delivered_at']);
        });
        Schema::dropIfExists('pickup_events');
    }
};
