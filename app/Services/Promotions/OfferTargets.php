<?php

namespace App\Services\Promotions;

use App\Models\CatalogCategory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class OfferTargets
{
    private ?array $categoryParents = null;

    public function categories(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $this->categoryParents ??= CatalogCategory::query()->pluck('parent_id', 'id')->all();
        $selected = array_fill_keys($ids, true);
        do {
            $before = count($selected);
            foreach ($this->categoryParents as $id => $parent) {
                if (isset($selected[$parent])) {
                    $selected[$id] = true;
                }
            }
        } while ($before !== count($selected));

        return array_keys($selected);
    }

    public function products(Builder $query, array $target): Builder
    {
        $query->whereNotIn('products.id', $target['excluded'] ?? []);
        if (($target['mode'] ?? null) === 'all') {
            return $query;
        }

        $categories = $this->categories($target['categories'] ?? []);

        return $query->where(fn (Builder $match) => $match
            ->whereIn('products.id', $target['products'] ?? [])
            ->orWhereIn('brand_id', $target['brands'] ?? [])
            ->orWhereIn('primary_category_id', $categories)
            ->orWhereIn('subcategory_id', $categories)
            ->orWhereHas('categories', fn (Builder $related) => $related->whereKey($categories)));
    }

    public function matches(Product $product, array $target): bool
    {
        if (in_array($product->id, $target['excluded'] ?? [], true)) {
            return false;
        }
        $categories = $target['categories'] ?? [];

        return ($target['mode'] ?? null) === 'all'
            || in_array($product->id, $target['products'] ?? [], true)
            || in_array($product->brand_id, $target['brands'] ?? [], true)
            || ($categories !== [] && (
                in_array($product->primary_category_id, $categories, true)
                || in_array($product->subcategory_id, $categories, true)
                || $product->categories->contains(fn ($category) => in_array($category->id, $categories, true))
            ));
    }

    public function buyer(User $buyer, array $audience): bool
    {
        return match ($audience['mode'] ?? 'all') {
            'companies' => in_array((int) $buyer->company_id, $audience['companies'] ?? [], true),
            'groups' => in_array($buyer->company?->plan, $audience['groups'] ?? [], true),
            default => true,
        };
    }
}
