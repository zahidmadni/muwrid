<?php

namespace App\Models;

use App\Models\Concerns\HasCatalogTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CatalogCategory extends Model
{
    use HasCatalogTranslations, SoftDeletes;

    protected $fillable = ['translations', 'image_path', 'sort_order', 'active', 'parent_id'];

    protected function casts(): array
    {
        return ['translations' => 'array', 'active' => 'boolean'];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class);
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'catalog_category_product', 'category_id');
    }
}
