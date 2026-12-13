<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Stock MUWRID holds in its own warehouse. products.stock_quantity stays the vendor's declared availability.
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('warehouse_quantity')->default(0);
        });
        // Units of the line served from warehouse stock; the rest goes to the vendor.
        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedInteger('warehouse_quantity')->default(0);
        });
        Schema::create('stock_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('status', 16)->default('reserved');
            $table->timestamps();
            $table->index(['product_id', 'status']);
        });
        Schema::table('procurement_settings', function (Blueprint $table) {
            $table->boolean('warehouse_first')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('procurement_settings', fn (Blueprint $table) => $table->dropColumn('warehouse_first'));
        Schema::dropIfExists('stock_reservations');
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('warehouse_quantity'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('warehouse_quantity'));
    }
};
