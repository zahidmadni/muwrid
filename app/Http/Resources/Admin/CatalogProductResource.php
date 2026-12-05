<?php

namespace App\Http\Resources\Admin;

use App\Services\UploadStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Blade;

class CatalogProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $translations = $this->translations ?? [];
        $default = config('localization.default');
        $translations[$default] = array_replace(
            $translations[$default] ?? [],
            ['name' => $this->resource->name, 'description' => $this->resource->description],
        );

        return [
            'id' => $this->id,
            'name' => $this->resource->catalogText('name'),
            'description' => $this->resource->catalogText('description'),
            'translations' => $translations,
            'category' => $this->category,
            'sku' => $this->sku,
            'price' => number_format($this->price / 100, 2, '.', ''),
            'unit' => $this->unit,
            'unit_id' => $this->unit_id,
            'catalog_unit' => $this->whenLoaded('catalogUnit', fn () => new CatalogEntryResource($this->catalogUnit)),
            'illustration' => $this->illustration,
            'color' => $this->color,
            'active' => $this->active,
            'brand_id' => $this->brand_id,
            'brand' => $this->whenLoaded('brand', fn () => new CatalogEntryResource($this->brand)),
            'categories' => CatalogEntryResource::collection($this->whenLoaded('categories')),
            'stock_quantity' => $this->stock_quantity,
            'thumbnail_url' => $this->when($request->boolean('related') && ($request->filled('brand_id') || $request->filled('category_id') || $request->filled('unit_id')), fn () => $this->image_path
                ? UploadStorage::url($this->image_path)
                : 'data:image/svg+xml;base64,'.base64_encode(Blade::render('<x-product-art :type="$type" xmlns="http://www.w3.org/2000/svg" />', ['type' => $this->illustration]))),
            'image_url' => $this->image_path ? UploadStorage::url($this->image_path) : null,
        ];
    }
}
