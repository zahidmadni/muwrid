<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->string('contact_role', 100)->nullable();
            $table->string('whatsapp', 32)->nullable();
            $table->string('business_email')->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->string('cr_document')->nullable();
            $table->string('premises_photo')->nullable();
            $table->string('logo')->nullable();
            $table->string('status', 16)->default('active');
            $table->unsignedInteger('pickup_sla_minutes')->nullable();
            $table->text('internal_notes')->nullable();
        });

        Schema::create('vendor_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('role', 16);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_users');

        Schema::table('vendors', function (Blueprint $table) {
            $table->dropColumn(['contact_role', 'whatsapp', 'business_email', 'latitude', 'longitude',
                'cr_document', 'premises_photo', 'logo', 'status', 'pickup_sla_minutes', 'internal_notes']);
        });
    }
};
