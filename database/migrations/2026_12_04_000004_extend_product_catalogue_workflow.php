<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('vendor_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('vendor_sku', 100)->nullable();
            $table->unique(['vendor_id', 'vendor_sku']);
            $table->string('barcode', 64)->nullable()->unique();
            $table->foreignId('primary_category_id')->nullable()->constrained('catalog_categories')->restrictOnDelete();
            $table->foreignId('subcategory_id')->nullable()->constrained('catalog_categories')->restrictOnDelete();
            $table->unsignedBigInteger('vendor_cost')->nullable();
            $table->unsignedSmallInteger('vat_basis_points')->default(1500);
            $table->unsignedInteger('minimum_order')->default(1);
            $table->unsignedInteger('units_per_carton')->nullable();
            foreach (['weight_kg', 'length_cm', 'width_cm', 'height_cm'] as $dimension) {
                $table->decimal($dimension, 12, 3)->nullable();
            }
            $table->boolean('available')->default(true);
            $table->string('approval_status', 24)->default('approved');
            $table->string('operational_status', 16)->default('active');
            $table->string('creation_source', 24)->default('legacy');
            $table->text('vendor_remarks')->nullable();
            $table->text('admin_notes')->nullable();
            $table->index(['active', 'approval_status', 'operational_status', 'available'], 'products_catalogue_visibility_idx');
            $table->index(['vendor_id', 'approval_status']);
        });
        Schema::create('product_change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kind', 16);
            $table->string('status', 24)->default('pending');
            $table->json('existing_values');
            $table->json('proposed_values');
            $table->text('reason')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('created_at');
            $table->index(['product_id', 'status']);
            $table->index(['vendor_id', 'status']);
        });
        Schema::create('product_audit_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('vendor_id')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->unsignedBigInteger('change_request_id')->nullable();
            $table->unsignedBigInteger('import_id')->nullable();
            $table->string('actor_type', 16);
            $table->string('action', 32);
            $table->string('source', 24);
            $table->string('field', 64);
            $table->json('old_value')->nullable();
            $table->json('new_value')->nullable();
            $table->timestamp('created_at');
            $table->index(['product_id', 'id']);
            $table->index(['vendor_id', 'id']);
        });
        Schema::create('product_approval_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->json('rules');
            $table->boolean('admin_auto_approve')->default(true);
            $table->boolean('admin_auto_publish')->default(true);
            $table->boolean('require_stock')->default(false);
            $table->timestamps();
        });
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('product_approval_settings');
        Schema::dropIfExists('product_audit_entries');
        Schema::dropIfExists('product_change_requests');
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_catalogue_visibility_idx');
            $table->dropIndex(['vendor_id', 'approval_status']);
            $table->dropUnique(['vendor_id', 'vendor_sku']);
            $table->dropUnique(['barcode']);
            foreach (['vendor_id', 'primary_category_id', 'subcategory_id'] as $field) {
                $table->dropConstrainedForeignId($field);
            }
            $table->dropColumn([
                'vendor_sku', 'barcode', 'vendor_cost', 'vat_basis_points', 'minimum_order', 'units_per_carton',
                'weight_kg', 'length_cm', 'width_cm', 'height_cm', 'available', 'approval_status', 'operational_status',
                'creation_source', 'vendor_remarks', 'admin_notes',
            ]);
        });
    }
};
