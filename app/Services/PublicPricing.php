<?php

namespace App\Services;

use App\Models\PricingAddOn;
use App\Models\PricingPlan;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class PublicPricing
{
    public function plans(): Collection
    {
        try {
            return PricingPlan::query()->where('published', true)->orderBy('position')->orderBy('id')->get()->keyBy('code');
        } catch (QueryException $exception) {
            if (Schema::hasTable('pricing_plans')) {
                throw $exception;
            }

            return collect(self::defaultPlans())->keyBy('code');
        }
    }

    public function comparison(Collection $plans): array
    {
        return collect(config('pricing.comparison'))->map(function (array $row, int|string $key) use ($plans) {
            [$label, $labelAr, , $group] = $row;

            $values = $plans->map(fn (PricingPlan $plan) => match ($key) {
                'users' => $plan->user_limit ?? 'Unlimited*',
                'locations' => $plan->inventory_limit,
                default => $plan->comparison[$key] ?? 'No',
            });

            return [$label, $labelAr, $values, $group];
        })->all();
    }

    public function addOns(): array
    {
        try {
            $entries = PricingAddOn::query()->where('published', true)->orderBy('position')->orderBy('id')->get();
        } catch (QueryException $exception) {
            if (Schema::hasTable('pricing_add_ons')) {
                throw $exception;
            }

            $entries = collect(self::defaultAddOns());
        }

        $addOns = $entries->groupBy('group_id');

        return collect(config('pricing.add_ons'))->map(function (array $group, int $key) use ($addOns) {
            [$name, $nameAr, $icon] = $group;

            return [$name, $nameAr, $icon, $addOns->get($key, collect())];
        })->filter(fn (array $group) => $group[3]->isNotEmpty())->all();
    }

    public static function defaultPlans(): array
    {
        $comparison = config('pricing.comparison');
        $position = 0;
        $plans = [];

        foreach (config('pricing.plans') as $code => [$nameEn, $nameAr, $price, $audience, $action, $features]) {
            $values = array_map(fn (array $row) => $row[2][$position], $comparison);
            $users = $values['users'];
            $locations = $values['locations'];
            unset($values['users'], $values['locations']);

            $plans[] = new PricingPlan([
                'code' => $code, 'name_en' => $nameEn, 'name_ar' => $nameAr,
                'audience_en' => $audience[0], 'audience_ar' => $audience[1],
                'action_en' => $action[0], 'action_ar' => $action[1], 'price' => $price,
                'price_from' => $code === 'enterprise', 'user_limit' => is_int($users) ? $users : null,
                'inventory_limit' => $locations, 'features' => $features, 'comparison' => $values,
                'featured' => $code === 'growth', 'published' => true, 'position' => (++$position) * 10,
            ]);
        }

        return $plans;
    }

    public static function defaultAddOns(): array
    {
        $entries = [];
        foreach (config('pricing.add_ons') as $group => [, , , $items]) {
            foreach ($items as $index => [$nameEn, $nameAr, $price, $type]) {
                $entries[] = new PricingAddOn([
                    'group_id' => $group, 'name_en' => $nameEn, 'name_ar' => $nameAr,
                    'price' => $price, 'price_type' => $type, 'published' => true, 'position' => ($index + 1) * 10,
                ]);
            }
        }

        return $entries;
    }
}
