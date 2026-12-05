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
        foreach (['catalog_categories', 'catalog_brands'] as $table) {
            Schema::create($table, function (Blueprint $table) {
                $table->id();
                $table->json('translations');
                $table->string('image_path')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('active')->default(true)->index();
                $table->timestamps();
            });
        }
        Schema::table('catalog_categories', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->constrained('catalog_categories')->restrictOnDelete();
            $table->index(['parent_id', 'sort_order']);
        });
        Schema::table('catalog_brands', fn (Blueprint $table) => $table->index(['sort_order', 'id']));
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('brand_id')->nullable()->constrained('catalog_brands')->restrictOnDelete();
            $table->json('translations')->nullable();
            $table->index(['active', 'id']);
        });
        Schema::create('catalog_category_product', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained('catalog_categories')->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->primary(['category_id', 'product_id']);
            $table->index(['product_id', 'category_id']);
        });
        Schema::create('catalog_write_lock', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->boolean('marker')->default(false);
        });
        DB::table('catalog_write_lock')->insert(['id' => 1]);
        $this->linkExistingCategories();
        app(PlatformAccess::class)->registerPermissions();
    }

    private function linkExistingCategories(): void
    {
        $locale = config('localization.default');
        DB::table('products')->select('id', 'category')->chunkById(500, function ($products) use ($locale) {
            $ids = [];
            $assignments = [];
            foreach ($products as $product) {
                $name = trim($product->category);
                if ($name === '') {
                    continue;
                }
                if (! isset($ids[$name])) {
                    $ids[$name] = DB::table('catalog_categories')->whereNull('parent_id')
                        ->where("translations->{$locale}->name", $name)->value('id')
                        ?? DB::table('catalog_categories')->insertGetId([
                            'translations' => json_encode([$locale => ['name' => $name]], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                }
                $assignments[] = ['product_id' => $product->id, 'category_id' => $ids[$name]];
            }
            if ($assignments !== []) {
                DB::table('catalog_category_product')->insert($assignments);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_write_lock');
        Schema::dropIfExists('catalog_category_product');
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['active', 'id']);
            $table->dropConstrainedForeignId('brand_id');
            $table->dropColumn('translations');
        });
        Schema::dropIfExists('catalog_categories');
        Schema::dropIfExists('catalog_brands');
    }
};
