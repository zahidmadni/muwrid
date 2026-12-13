<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_companies', function (Blueprint $table) {
            $table->id();
            $table->string('name_en');
            $table->string('name_ar');
            $table->string('code', 32)->unique();
            $table->string('tracking_url', 500)->nullable();
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });
        Schema::table('pickup_tasks', function (Blueprint $table) {
            $table->foreignId('shipping_company_id')->nullable()->after('courier_id')->constrained()->restrictOnDelete();
            $table->string('tracking_number', 80)->nullable()->after('shipping_company_id');
            $table->string('tracking_url', 500)->nullable()->after('tracking_number');
        });
        $now = now();
        DB::table('shipping_companies')->insert(array_map(fn ($row) => [
            'name_en' => $row[0], 'name_ar' => $row[1], 'code' => $row[2], 'active' => true, 'created_at' => $now, 'updated_at' => $now,
        ], [
            ['Aramex', 'أرامكس', 'ARAMEX'],
            ['J&T Express', 'جي آند تي إكسبريس', 'JT'],
            ['Redbox', 'ريدبوكس', 'REDBOX'],
            ['SMSA Express', 'سمسا إكسبريس', 'SMSA'],
            ['SPL', 'سبل', 'SPL'],
        ]));
    }

    public function down(): void
    {
        Schema::table('pickup_tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shipping_company_id');
            $table->dropColumn(['tracking_number', 'tracking_url']);
        });
        Schema::dropIfExists('shipping_companies');
    }
};
