<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            // Halalas. Only changed together with a wallet entry.
            $table->unsignedBigInteger('wallet_balance')->default(0);
        });
        Schema::create('wallet_entries', function (Blueprint $table) {
            $table->id();
            // One per submitted form, so a repeated click changes the balance once.
            $table->uuid('reference')->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('payment_transaction_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->bigInteger('amount');
            $table->unsignedBigInteger('balance_after');
            $table->string('note')->nullable();
            $table->timestamps();
        });
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->string('option', 12)->default('card')->after('payment_method');
        });
        Schema::table('payment_methods', function (Blueprint $table) {
            // Installments work only after the gateway switches them on for the merchant account.
            $table->boolean('tabby')->default(false);
            $table->boolean('tamara')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('payment_methods', fn (Blueprint $table) => $table->dropColumn(['tabby', 'tamara']));
        Schema::table('payment_transactions', fn (Blueprint $table) => $table->dropColumn('option'));
        Schema::dropIfExists('wallet_entries');
        Schema::table('companies', fn (Blueprint $table) => $table->dropColumn('wallet_balance'));
    }
};
