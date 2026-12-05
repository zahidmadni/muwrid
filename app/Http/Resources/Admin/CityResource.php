<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name_en,
            'name_en' => $this->name_en,
            'name_ar' => $this->name_ar,
            'code' => $this->code,
            'country_id' => $this->country_id,
            'country_name' => $this->country_name,
            'region' => app()->isLocale('ar') ? $this->region_ar : $this->region_en,
            'region_en' => $this->region_en,
            'region_ar' => $this->region_ar,
            'active' => $this->active,
        ];
    }
}
