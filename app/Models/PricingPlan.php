<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PricingPlan extends Model
{
    protected $fillable = [
        'code', 'name_en', 'name_ar', 'audience_en', 'audience_ar', 'action_en', 'action_ar',
        'price', 'price_from', 'user_limit', 'inventory_limit', 'features', 'comparison',
        'featured', 'published', 'position',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer', 'user_limit' => 'integer', 'inventory_limit' => 'integer',
            'price_from' => 'boolean', 'featured' => 'boolean', 'published' => 'boolean',
            'features' => 'array', 'comparison' => 'array',
        ];
    }
}
