<?php

namespace App\Services\ProductCatalogue;

use App\Models\Product;
use App\Models\Tag;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Normalizer;

/** Hashtag-style product tags, stored without the # in one normal form. */
final class ProductTags
{
    public const LIMIT = 20;
    public const LENGTH = 50;

    /** "#Office Chair" becomes "office_chair"; Arabic vowel marks and tatweel are dropped. */
    public static function name(string $value): string
    {
        $value = mb_strtolower(Normalizer::normalize($value, Normalizer::FORM_KC) ?: '');
        $value = preg_replace('/[\x{0640}\x{064B}-\x{065F}\x{0670}]/u', '', $value);
        $value = preg_replace('/[\s_]+/u', '_', trim($value));
        $value = preg_replace('/[^\p{L}\p{M}\p{N}_-]/u', '', $value);

        return trim(mb_substr(trim($value, '_-'), 0, self::LENGTH), '_-');
    }

    /** Unique names in a fixed order, or null when there are none. */
    public static function normalize(array $values): ?array
    {
        $names = array_values(array_unique(array_filter(array_map(self::name(...), $values), fn (string $name) => $name !== '')));
        sort($names, SORT_STRING);

        return $names ?: null;
    }

    public static function of(Product $product): ?array
    {
        return self::normalize($product->tags->pluck('name')->all());
    }

    public static function save(Product $product, ?array $names): void
    {
        $ids = array_map(fn (string $name) => Tag::firstOrCreate(['name' => $name])->id, $names ?? []);
        if (array_filter($product->tags()->sync($ids))) {
            $product->touch();
        }
        $product->unsetRelation('tags');
    }

    /** Tags in use, for suggestions. */
    public static function used(): array
    {
        return Tag::has('products')->orderBy('name')->pluck('name')->all();
    }

    /**
     * Marketplace search: words match as before or by tag, and each #tag must be on the product.
     * $words adds the regular text conditions to the query it is given.
     */
    public static function search(Builder $products, string $term, Closure $words): void
    {
        $parts = preg_split('/(?:^|\s)#/u', $term) ?: [$term];
        $text = trim(array_shift($parts));
        if ($text !== '') {
            $tag = self::name($text);
            $products->where(fn (Builder $matching) => $words($matching, $text)
                ->when($tag !== '', fn (Builder $query) => $query->orWhereHas('tags', fn (Builder $tags) => $tags->where('tags.name', 'like', $tag.'%'))));
        }
        foreach (array_filter(array_map(self::name(...), $parts), fn (string $name) => $name !== '') as $name) {
            // A tag that is still being typed finds the tags starting with it.
            $exact = Product::visibleToCustomers()->whereHas('tags', fn (Builder $tags) => $tags->where('tags.name', $name))->exists();
            $products->whereHas('tags', fn (Builder $tags) => $exact
                ? $tags->where('tags.name', $name)
                : $tags->where('tags.name', 'like', $name.'%'));
        }
    }
}
