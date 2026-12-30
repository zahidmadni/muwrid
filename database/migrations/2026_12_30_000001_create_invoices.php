<?php

use App\Models\Invoice;
use App\Models\PaymentTransaction;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            // No gaps, unlike the id: the next number is taken inside the payment's own database transaction.
            $table->unsignedBigInteger('sequence')->unique();
            $table->foreignId('payment_transaction_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('vat');
            // Names and seller details as they were on the day of the payment.
            $table->json('details');
            $table->timestamp('issued_at');
            $table->timestamps();
        });
        PaymentTransaction::where('status', 'paid')->orderBy('paid_at')->orderBy('id')->get()->each(fn ($payment) => Invoice::issue($payment));
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
