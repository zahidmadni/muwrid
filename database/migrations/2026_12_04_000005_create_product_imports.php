<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_import_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('kind', 16);
            $table->string('version', 32);
            $table->string('filename');
            $table->string('file_path')->nullable();
            $table->char('checksum', 64);
            $table->string('status', 24)->default('uploaded');
            $table->string('mode', 12)->nullable();
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('successful')->default(0);
            $table->unsignedInteger('failed')->default(0);
            $table->unsignedInteger('skipped')->default(0);
            $table->unsignedInteger('created_products')->default(0);
            $table->unsignedInteger('updated_products')->default(0);
            $table->unsignedInteger('change_requests')->default(0);
            $table->text('processing_error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->unique(['uploaded_by', 'kind', 'checksum'], 'product_import_uploader_file_unique');
            $table->index(['vendor_id', 'created_at']);
        });
        Schema::create('product_import_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('product_import_batches')->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->string('status', 12);
            $table->unsignedBigInteger('product_id')->nullable();
            $table->json('input');
            $table->json('comparison');
            $table->json('errors');
            $table->boolean('created_product')->default(false);
            $table->boolean('changed_product')->default(false);
            $table->unsignedSmallInteger('created_requests')->default(0);
            $table->unique(['batch_id', 'number']);
            $table->index(['batch_id', 'status', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_import_rows');
        Schema::dropIfExists('product_import_batches');
    }
};
