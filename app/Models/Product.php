<?php

namespace App\Models;

use App\Models\Concerns\HasCatalogTranslations;
use App\Services\UploadStorage;
use App\Services\ProductCatalogue\ProductMedia;
use App\Services\ProductCatalogue\ProductVisibility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasCatalogTranslations;

    protected $guarded = ['id'];

    /** Set by BuyerPrices when price holds one buyer's Muwrid price instead of the normal one. */
    public bool $hasBuyerPrice = false;

    protected function casts(): array
    {
        return [
            'active' => 'boolean', 'available' => 'boolean', 'gallery_ids' => 'array', 'variants' => 'array', 'variant_stock' => 'array', 'stock_quantity' => 'integer', 'translations' => 'array',
            'price' => 'integer', 'vendor_cost' => 'integer', 'vat_basis_points' => 'integer',
            'minimum_order' => 'integer', 'units_per_carton' => 'integer', 'brand_id' => 'integer', 'unit_id' => 'integer',
            'primary_category_id' => 'integer', 'subcategory_id' => 'integer', 'vendor_id' => 'integer',
            'weight_kg' => 'decimal:3', 'length_cm' => 'decimal:3', 'width_cm' => 'decimal:3', 'height_cm' => 'decimal:3',
        ];
    }

    protected $hidden = ['vendor_cost', 'admin_notes', 'variants', 'variant_stock'];

    public function scopeVisibleToCustomers(Builder $query): Builder
    {
        return ProductVisibility::apply($query);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function primaryCategory(): BelongsTo
    {
        return $this->belongsTo(CatalogCategory::class, 'primary_category_id');
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(CatalogCategory::class);
    }

    public function galleryImages(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    public function galleryUrls(): array
    {
        return $this->galleryImages->mapWithKeys(function (ProductImage $image) {
            $url = ProductMedia::publicUrl($image->path);

            return $url ? [$image->id => $url] : [];
        })->all();
    }

    public function catalogueThumbnailUrl(): ?string
    {
        $id = $this->gallery_ids[0] ?? null;
        $path = $id ? $this->galleryImages->firstWhere('id', $id)?->path : $this->image_path;

        return ProductMedia::thumbnailUrl($path) ?? $this->catalogueImageUrl();
    }

    public function catalogueImageUrl(): ?string
    {
        if ($primary = $this->gallery_ids[0] ?? null) {
            return $this->galleryUrls()[$primary] ?? route('catalogue.image', ['product' => $this->id, 'image' => $primary]);
        }

        return $this->image_path ? UploadStorage::url($this->image_path) : null;
    }

    public function catalogUnit(): BelongsTo
    {
        return $this->belongsTo(CatalogUnit::class, 'unit_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(CatalogBrand::class, 'brand_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(CatalogCategory::class, 'catalog_category_product', 'product_id', 'category_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function orders()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reservations()
    {
        return $this->hasMany(StockReservation::class);
    }
}
