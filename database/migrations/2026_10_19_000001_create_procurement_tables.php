<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->timestamp('trial_ends_at');
            $t->string('plan')->default('growth');
            $t->string('stripe_customer_id')->nullable()->unique();
            $t->string('stripe_subscription_id')->nullable()->unique();
            $t->string('subscription_status')->default('trialing');
            $t->timestamp('subscription_ends_at')->nullable();
            $t->unsignedBigInteger('stripe_event_created')->default(0);
            $t->boolean('cancel_at_period_end')->default(false);
            $t->timestamps();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete();
        });
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('category');
            $t->string('sku')->unique();
            $t->text('description');
            $t->unsignedInteger('price');
            $t->string('unit');
            $t->string('illustration');
            $t->string('color');
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained();
            $t->string('number')->unique();
            $t->string('status')->default('pending');
            $t->string('department');
            $t->text('delivery_address');
            $t->text('notes')->nullable();
            $t->unsignedInteger('subtotal');
            $t->unsignedInteger('tax');
            $t->unsignedInteger('total');
            $t->timestamps();
        });
        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->string('name');
            $t->unsignedInteger('quantity');
            $t->unsignedInteger('price');
            $t->timestamps();
        });
        Schema::create('stripe_events', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stripe_events');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('products');
        Schema::table('users', fn (Blueprint $t) => $t->dropConstrainedForeignId('company_id'));
        Schema::dropIfExists('companies');
    }
};
