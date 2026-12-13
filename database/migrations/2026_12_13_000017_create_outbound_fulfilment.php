<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('picking_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('number', 16)->nullable()->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // open → completed, or short (a line was not found) until an admin accepts the shortage; cancelled with the order.
            $table->string('status', 16)->default('open')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->text('shortage_note')->nullable();
            $table->timestamps();
        });
        Schema::create('picking_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('picking_task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_location_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('picked')->default(0);
            $table->unsignedInteger('short')->default(0);
            $table->timestamps();
        });
        Schema::create('packing_records', function (Blueprint $table) {
            $table->id();
            $table->string('number', 16)->nullable()->unique();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('picking_task_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('cartons');
            $table->decimal('weight_kg', 10, 2)->nullable();
            $table->decimal('length_cm', 8, 1)->nullable();
            $table->decimal('width_cm', 8, 1)->nullable();
            $table->decimal('height_cm', 8, 1)->nullable();
            $table->text('notes')->nullable();
            $table->string('photo_path')->nullable();
            $table->foreignId('packed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('packed_at')->nullable();
            $table->timestamps();
        });
        Schema::table('pickup_tasks', function (Blueprint $table) {
            // Customer deliveries (direction 'delivery') belong to an order directly.
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('receiver_name', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pickup_tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('order_id');
            $table->dropColumn('receiver_name');
        });
        Schema::dropIfExists('packing_records');
        Schema::dropIfExists('picking_lines');
        Schema::dropIfExists('picking_tasks');
    }
};
