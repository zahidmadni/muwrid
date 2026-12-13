<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('procurements', function (Blueprint $table) {
            $table->string('fulfillment_status', 32)->nullable();
        });
        Schema::create('pickup_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('procurement_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('revision');
            $table->unique(['procurement_id', 'revision']);
            $table->json('origin');
            $table->json('contents');
            $table->text('instructions')->nullable();
            $table->unsignedInteger('cartons')->nullable();
            $table->decimal('weight_kg', 12, 3)->nullable();
            $table->string('dimensions')->nullable();
            $table->unsignedInteger('sla_minutes')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('courier_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->string('status', 24)->default('unassigned')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pickup_tasks');
        Schema::table('procurements', fn (Blueprint $table) => $table->dropColumn('fulfillment_status'));
    }
};
