<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Hero banners shown at the top of the buyer marketplace and managed from admin settings. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_banners', function (Blueprint $table) {
            $table->id();
            $table->string('title_en', 120)->nullable();
            $table->string('title_ar', 120)->nullable();
            $table->string('text_en', 240)->nullable();
            $table->string('text_ar', 240)->nullable();
            $table->string('button_en', 40)->nullable();
            $table->string('button_ar', 40)->nullable();
            $table->string('link', 500)->nullable();
            $table->string('image');
            $table->string('mobile_image')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_banners');
    }
};
