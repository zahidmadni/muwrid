<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name_en', 50);
            $table->string('name_ar', 50);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        $now = now();
        DB::table('payment_methods')->insert([
            ['code' => 'tap', 'name_en' => 'Tap', 'name_ar' => 'تاب', 'is_default' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'noon', 'name_en' => 'Noon Payments', 'name_ar' => 'نون للمدفوعات', 'is_default' => false, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'geidea', 'name_en' => 'Geidea', 'name_ar' => 'جيديا', 'is_default' => false, 'created_at' => $now, 'updated_at' => $now],
        ]);

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->uuid('reference')->unique();
            $table->string('callback_token', 64);
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('payment_method', 20);
            $table->string('gateway_reference')->nullable()->index();
            $table->string('purpose', 30);
            $table->string('plan', 50)->nullable();
            // Halalas, like order totals. The amount includes the VAT.
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('vat')->default(0);
            $table->char('currency', 3)->default('SAR');
            $table->string('status', 12)->default('pending');
            $table->string('locale', 5);
            $table->text('redirect_url')->nullable();
            $table->string('failure_reason')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('payment_methods');
    }
};
