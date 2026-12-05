<?php

namespace App\Models;

use App\Models\Concerns\HasCatalogTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CatalogBrand extends Model
{
    use HasCatalogTranslations, SoftDeletes;

    protected $fillable = ['translations', 'image_path', 'sort_order', 'active'];

    protected function casts(): array
    {
        return ['translations' => 'array', 'active' => 'boolean'];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'brand_id');
    }
}
