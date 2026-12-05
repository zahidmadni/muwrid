<?php

namespace App\Http\Resources\Admin;

use App\Services\UploadStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CatalogEntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->resource->catalogText('name'),
            'slug' => $this->resource->catalogText('slug'),
            'description' => $this->resource->catalogText('description'),
            'translations' => $this->translations,
            'active' => $this->active,
            'sort_order' => $this->sort_order,
            'parent_id' => $this->parent_id,
            'image_url' => $this->image_path ? UploadStorage::url($this->image_path) : null,
            'children' => self::collection($this->whenLoaded('children')),
            'products_count' => $this->whenCounted('products'),
        ];
    }
}
