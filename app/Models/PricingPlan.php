<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PricingPlan extends Model
{
    protected $fillable = [
        'code', 'name_en', 'name_ar', 'audience_en', 'audience_ar', 'action_en', 'action_ar',
        'price', 'price_from', 'credit_limit', 'user_limit', 'inventory_limit', 'features', 'comparison',
        'featured', 'published', 'active', 'position',
    ];

    protected $hidden = ['recommendation_slot'];

    public function isActive(): bool
    {
        return $this->active && $this->published;
    }

    public function scopeWithActiveStatus(Builder $query, bool $active = true): Builder
    {
        return $active
            ? $query->where('active', true)->where('published', true)
            : $query->where(fn (Builder $query) => $query->where('active', false)->orWhere('published', false));
    }

    protected function casts(): array
    {
        return [
            'price' => 'integer', 'user_limit' => 'integer', 'inventory_limit' => 'integer',
            'credit_limit' => 'decimal:2',
            'price_from' => 'boolean', 'featured' => 'boolean', 'published' => 'boolean', 'active' => 'boolean',
            'features' => 'array', 'comparison' => 'array',
        ];
    }
}
