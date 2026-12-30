<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discount_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->unsignedTinyInteger('percent');
            $table->unsignedInteger('max_uses')->nullable();
            // The last day it works.
            $table->date('expires_on')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->foreignId('discount_code_id')->nullable()->constrained()->restrictOnDelete();
            // Halalas before VAT. "amount" is what is left to pay.
            $table->unsignedBigInteger('discount')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('discount_code_id');
            $table->dropColumn('discount');
        });
        Schema::dropIfExists('discount_codes');
    }
};
