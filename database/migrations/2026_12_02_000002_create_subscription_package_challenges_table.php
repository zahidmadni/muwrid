<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_package_challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->string('original_plan');
            $table->string('package');
            $table->string('reason', 500);
            $table->string('nonce', 32);
            $table->string('digest', 64);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->unique(['user_id', 'company_id'], 'subscription_package_challenges_owner_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_package_challenges');
    }
};
