<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Who created an order on a buyer's behalf, and which import file and batch it came from. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('source')->constrained('users')->nullOnDelete();
            $table->uuid('import_batch')->nullable()->after('created_by')->index();
            $table->string('import_file')->nullable()->after('import_batch');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropIndex(['import_batch']);
            $table->dropColumn(['import_batch', 'import_file']);
        });
    }
};
