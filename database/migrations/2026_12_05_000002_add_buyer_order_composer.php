<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buyer_order_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('token');
            $table->json('details');
            $table->json('lines');
            $table->unsignedTinyInteger('step')->default(1);
            $table->timestamps();
            $table->unique(['company_id', 'user_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->uuid('buyer_submission_token')->nullable();
            $table->unique(['company_id', 'user_id', 'buyer_submission_token'], 'orders_buyer_submission_unique');
            $table->string('priority', 12)->nullable();
            $table->date('required_delivery_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique('orders_buyer_submission_unique');
            $table->dropColumn(['buyer_submission_token', 'priority', 'required_delivery_date']);
        });

        Schema::dropIfExists('buyer_order_drafts');
    }
};
