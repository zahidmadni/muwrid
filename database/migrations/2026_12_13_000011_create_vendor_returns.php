<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_returns', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();
            $table->foreignId('vendor_id')->constrained()->restrictOnDelete();
            $table->foreignId('procurement_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('receiving_note_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('pickup_task_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 32)->default('requested')->index();
            $table->string('reason', 32);
            $table->text('reason_note')->nullable();
            $table->text('inspection_notes')->nullable();
            $table->boolean('replacement_required')->default(false);
            $table->unsignedBigInteger('return_cost')->nullable();
            $table->string('disposition', 24)->nullable();
            $table->text('vendor_response')->nullable();
            $table->timestamp('vendor_responded_at')->nullable();
            $table->text('rejected_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('vendor_return_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_return_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('receiving_note_line_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();
        });
        Schema::create('vendor_return_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_return_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['vendor_return_id', 'id']);
        });
        Schema::create('vendor_return_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_return_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('side', 16);
            $table->string('path');
            $table->string('name');
            $table->timestamps();
        });
        Schema::table('pickup_tasks', function (Blueprint $table) {
            $table->foreignId('procurement_id')->nullable()->change();
            $table->string('direction', 12)->default('inbound')->index();
            $table->foreignId('vendor_return_id')->nullable()->constrained()->nullOnDelete();
            $table->json('destination')->nullable();
        });
        Schema::table('vendor_returns', function (Blueprint $table) {
            // The inbound pickup that brings the vendor's replacement goods to the warehouse.
            $table->foreignId('replacement_pickup_id')->nullable()->after('replacement_required')->constrained('pickup_tasks')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('vendor_returns', fn (Blueprint $table) => $table->dropConstrainedForeignId('replacement_pickup_id'));
        Schema::table('pickup_tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vendor_return_id');
            $table->dropColumn(['direction', 'destination']);
        });
        Schema::dropIfExists('vendor_return_files');
        Schema::dropIfExists('vendor_return_events');
        Schema::dropIfExists('vendor_return_lines');
        Schema::dropIfExists('vendor_returns');
    }
};
