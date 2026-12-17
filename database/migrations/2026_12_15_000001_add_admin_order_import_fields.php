<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('reference', 64)->nullable()->unique();
            $table->date('ordered_on')->nullable();
            $table->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $table->string('receiver_name', 120)->nullable();
            $table->string('receiver_mobile', 20)->nullable();
            $table->string('payment_type', 12)->nullable();
            $table->string('payment_method', 20)->nullable();
            $table->unsignedSmallInteger('payment_within_days')->nullable();
            $table->unsignedInteger('delivery_charges')->default(0);
            $table->unsignedInteger('cod_amount')->default(0);
            $table->string('source', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['reference']);
            $table->dropConstrainedForeignId('warehouse_id');
            $table->dropColumn([
                'reference', 'ordered_on', 'receiver_name', 'receiver_mobile', 'payment_type', 'payment_method',
                'payment_within_days', 'delivery_charges', 'cod_amount', 'source',
            ]);
        });
    }
};
