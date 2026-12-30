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

    /** The package a customer gets when none is chosen: the first active plan that costs nothing. */
    public static function free(): ?self
    {
        return static::withActiveStatus()->where('price', 0)->where('price_from', false)->orderBy('position')->orderBy('id')->first();
    }

    /** Every package a company can be on, by code: the public plans, then the billing-only ones from config. */
    public static function packages(): array
    {
        $name = app()->isLocale('ar') ? 'name_ar' : 'name_en';
        $free = static::free()?->code;
        $public = static::withActiveStatus()->orderBy('position')->orderBy('id')->get()->mapWithKeys(fn (self $plan) => [
            $plan->code => ['name' => $plan->code === $free ? __('subscriptions.free_package', ['name' => $plan->$name]) : $plan->$name],
        ]);

        return $public->all() + config('subscriptions.plans');
    }

    /** Plans a company can pay for itself. "Starting from" prices go through sales. */
    public function scopeForSale(Builder $query): Builder
    {
        return $query->withActiveStatus()->where('price', '>', 0)->where('price_from', false);
    }

    /** Yearly price in riyals, also for a plan that is no longer offered. */
    public static function yearlyPrice(string $code): int
    {
        return (int) (static::where('code', $code)->value('price') ?? config('subscriptions.plans.'.$code.'.price', 0));
    }

    public static function label(string $code, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return static::where('code', $code)->value($locale === 'ar' ? 'name_ar' : 'name_en') ?? __(ucfirst($code), [], $locale);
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
