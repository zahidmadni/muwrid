<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->char('code', 2)->unique();
            $table->string('name_en');
            $table->string('name_ar');
        });

        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->constrained()->restrictOnDelete();
            $table->string('code', 32);
            $table->string('name_en');
            $table->string('name_ar');
            $table->string('region_en')->nullable();
            $table->string('region_ar')->nullable();
            $table->unique(['country_id', 'code']);
            $table->index(['country_id', 'name_en']);
            $table->index(['country_id', 'name_ar']);
        });

        Schema::table('vendors', function (Blueprint $table) {
            $table->foreignId('country_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('city_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropConstrainedForeignId('city_id');
            $table->dropConstrainedForeignId('country_id');
        });

        Schema::dropIfExists('cities');
        Schema::dropIfExists('countries');
    }
};
