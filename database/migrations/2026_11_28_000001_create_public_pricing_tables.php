<?php

use App\Services\PublicPricing;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name_en', 120);
            $table->string('name_ar', 120);
            $table->string('audience_en', 200);
            $table->string('audience_ar', 200);
            $table->string('action_en', 80);
            $table->string('action_ar', 80);
            $table->unsignedInteger('price');
            $table->boolean('price_from')->default(false);
            $table->unsignedInteger('user_limit')->nullable();
            $table->unsignedInteger('inventory_limit');
            $table->json('features');
            $table->json('comparison');
            $table->boolean('featured')->default(false);
            $table->boolean('published')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('pricing_add_ons', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('group_id');
            $table->string('name_en', 160);
            $table->string('name_ar', 160);
            $table->unsignedInteger('price')->nullable();
            $table->string('price_type', 12);
            $table->boolean('published')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        $timestamps = ['created_at' => now(), 'updated_at' => now()];
        foreach (PublicPricing::defaultPlans() as $plan) {
            DB::table('pricing_plans')->insert($plan->getAttributes() + $timestamps);
        }
        foreach (PublicPricing::defaultAddOns() as $addOn) {
            DB::table('pricing_add_ons')->insert($addOn->getAttributes() + $timestamps);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_add_ons');
        Schema::dropIfExists('pricing_plans');
    }
};
