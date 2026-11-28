<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('homepage_content', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->json('content');
            $table->unsignedBigInteger('revision');
        });

        Schema::create('website_inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->string('status', 20)->default('new');
            $table->string('company', 160)->nullable();
            $table->string('name', 120);
            $table->string('email');
            $table->string('phone', 40)->nullable();
            $table->string('business_type', 120)->nullable();
            $table->unsignedInteger('employees')->nullable();
            $table->text('message');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_inquiries');
        Schema::dropIfExists('homepage_content');
    }
};
