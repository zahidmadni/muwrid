<?php

use App\Services\PlatformAccess;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_units', function (Blueprint $table) {
            $table->id();
            $table->json('translations');
            $table->string('image_path')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
            $table->index(['sort_order', 'id']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('unit_id')->nullable()->constrained('catalog_units')->restrictOnDelete();
        });

        $locale = config('localization.default');
        DB::table('products')->select('id', 'unit')->chunkById(500, function ($products) use ($locale) {
            foreach ($products->groupBy(fn ($product) => trim($product->unit)) as $name => $group) {
                if ($name === '') {
                    continue;
                }
                $name = (string) $name;
                $unitId = DB::table('catalog_units')->where("translations->{$locale}->name", $name)->value('id')
                    ?? DB::table('catalog_units')->insertGetId([
                        'translations' => json_encode([$locale => ['name' => $name]], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                DB::table('products')->whereIn('id', $group->pluck('id'))->update(['unit_id' => $unitId]);
            }
        });

        app(PlatformAccess::class)->registerPermissions();
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropConstrainedForeignId('unit_id'));
        Schema::dropIfExists('catalog_units');
    }
};
