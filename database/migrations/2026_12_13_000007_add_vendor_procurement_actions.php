<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            // Set when an admin moves the line to another vendor. Null means the product's own vendor.
            $table->foreignId('vendor_id')->nullable()->constrained()->restrictOnDelete();
            // Quantity agreed with the vendor. Null means the customer's ordered quantity.
            $table->unsignedInteger('procurement_quantity')->nullable();
            // Vendor cost snapshot in halalas, taken when the procurement request is created.
            $table->unsignedBigInteger('vendor_cost')->nullable();
        });
        Schema::table('procurements', function (Blueprint $table) {
            $table->date('expected_ready_on')->nullable();
            $table->string('cancel_reason', 24)->nullable();
            $table->text('cancel_note')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::create('procurement_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procurement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('field', 16);
            $table->string('original', 32)->nullable();
            $table->string('proposed', 32);
            $table->text('note')->nullable();
            $table->string('status', 12)->default('pending');
            $table->foreignId('proposed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
            $table->index(['procurement_id', 'status']);
        });
        Schema::create('procurement_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procurement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('side', 8);
            $table->text('body')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->timestamps();
            $table->index(['procurement_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('procurement_comments');
        Schema::dropIfExists('procurement_changes');
        Schema::table('procurements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn(['expected_ready_on', 'cancel_reason', 'cancel_note', 'cancelled_at']);
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vendor_id');
            $table->dropColumn(['procurement_quantity', 'vendor_cost']);
        });
    }
};
