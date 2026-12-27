<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // vendor_id marks imports made in the vendor portal; this is the vendor an admin picked for the whole file.
        Schema::table('product_import_batches', function (Blueprint $table) {
            $table->foreignId('target_vendor_id')->nullable()->after('vendor_id')->constrained('vendors')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('product_import_batches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('target_vendor_id');
        });
    }
};
