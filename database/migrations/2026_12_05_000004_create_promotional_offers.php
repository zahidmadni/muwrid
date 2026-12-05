<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotional_offers', function (Blueprint $table) {
            $table->id();
            $table->json('translations');
            $table->string('type', 24);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->boolean('enabled')->default(false);
            $table->boolean('show_badge')->default(true);
            $table->json('targets');
            $table->json('audience');
            $table->json('rules');
            $table->unsignedInteger('priority')->default(0);
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('buyer_limit')->nullable();
            $table->unsignedInteger('usage_count')->default(0);
            $table->unsignedTinyInteger('step')->default(1);
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['enabled', 'starts_at', 'ends_at']);
        });
        Schema::create('promotional_offer_buyer_usage', function (Blueprint $table) {
            $table->foreignId('offer_id')->constrained('promotional_offers');
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('uses');
            $table->primary(['offer_id', 'buyer_id']);
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedBigInteger('discount_total')->default(0);
            $table->json('promotion_snapshot')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn(['discount_total', 'promotion_snapshot']));
        Schema::dropIfExists('promotional_offer_buyer_usage');
        Schema::dropIfExists('promotional_offers');
    }
};
