<?php

namespace App\Services;

use App\Models\AdminAction;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Muwrid prices: what one buyer pays for a product instead of its normal price. They are final, so
 * promotions are not taken off them. A price below the current vendor cost is kept but not used.
 */
final class BuyerPrices
{
    /** Rules for pricing many products at once, besides "revert". */
    public const RULES = ['percent_off', 'percent_on', 'amount_off', 'amount_on', 'cost_percent', 'fixed'];

    /** The highest price a field accepts, in halalas. */
    private const MAX = 99999999;

    /** The buyer's prices in use, as agreed_product_id and agreed_price. */
    public function active(User $buyer): Builder
    {
        return $this->items($buyer)->join('products as priced', 'priced.id', '=', 'buyer_product_prices.product_id')
            ->whereRaw('buyer_product_prices.price >= COALESCE(priced.vendor_cost, 0)')
            ->select(['buyer_product_prices.product_id as agreed_product_id', 'buyer_product_prices.price as agreed_price']);
    }

    /** Prices in use, keyed by product id. */
    public function for(?User $buyer, ?array $products = null, bool $lock = false): array
    {
        if (! $buyer?->company_id || $products === []) {
            return [];
        }

        return $this->active($buyer)
            ->when($products !== null, fn (Builder $query) => $query->whereIn('buyer_product_prices.product_id', $products))
            ->when($lock, fn (Builder $query) => $query->lockForUpdate())
            ->pluck('agreed_price', 'agreed_product_id')->map(fn ($price) => (int) $price)->all();
    }

    /** Puts the buyer's prices on loaded products. Nothing is marked as changed, so saving a product never stores them. */
    public function apply(iterable $products, ?User $buyer, bool $lock = false): void
    {
        $products = collect($products);
        $prices = $this->for($buyer, $products->pluck('id')->all(), $lock);
        foreach ($products as $product) {
            if (isset($prices[$product->id])) {
                $product->setAttribute('price', $prices[$product->id])->syncOriginalAttribute('price');
                $product->hasBuyerPrice = true;
            }
        }
    }

    /** Every price set for the buyer, used or not, keyed by product id. */
    public function all(User $buyer): array
    {
        return $this->items($buyer)->pluck('price', 'product_id')->map(fn ($price) => (int) $price)->all();
    }

    /** Sets the price in halalas, or clears it with null. Returns false when nothing changed. */
    public function change(User $buyer, int $productId, ?int $price, bool $showCost): bool
    {
        return DB::transaction(function () use ($buyer, $productId, $price, $showCost) {
            $product = Product::whereKey($productId)->lockForUpdate()->firstOrFail();
            $before = $this->items($buyer)->where('product_id', $product->id)->value('price');
            $before = $before === null ? null : (int) $before;
            if ($price !== null && $price < (int) $product->vendor_cost) {
                throw ValidationException::withMessages(['price' => $showCost
                    ? __('buyer-prices.below_cost', ['price' => number_format($product->vendor_cost / 100, 2)])
                    : __('buyer-prices.below_cost_hidden')]);
            }
            if ($before === $price) {
                return false;
            }
            $this->store($buyer, $product, $before, $price);

            return true;
        }, 3);
    }

    /**
     * Prices many products by one rule, or clears them with "revert". The value is in halalas, or in hundredths of a
     * percent. Products the rule can't price keep what they have. With $dryRun nothing is stored.
     *
     * @return array{changed: array<int, ?int>, unchanged: int, skipped: list<array{id: int, reason: string}>}
     */
    public function changeMany(User $buyer, array $productIds, string $rule, int $value, bool $dryRun = false): array
    {
        return DB::transaction(function () use ($buyer, $productIds, $rule, $value, $dryRun) {
            $products = Product::whereKey($productIds)->orderBy('id')->when(! $dryRun, fn ($query) => $query->lockForUpdate())->get();
            $current = $this->all($buyer);
            $result = ['changed' => [], 'unchanged' => 0, 'skipped' => []];
            foreach ($products as $product) {
                $before = $current[$product->id] ?? null;
                $price = $this->priceByRule($product, $rule, $value);
                $reason = match (true) {
                    $rule === 'revert' => null,
                    $price === null => 'no_cost',
                    $price < (int) $product->vendor_cost => 'below_cost',
                    $price < 1 || $price > self::MAX => 'out_of_range',
                    default => null,
                };
                if ($reason) {
                    $result['skipped'][] = ['id' => $product->id, 'reason' => $reason];
                } elseif ($before === $price) {
                    $result['unchanged']++;
                } else {
                    $result['changed'][$product->id] = $price;
                    if (! $dryRun) {
                        $this->store($buyer, $product, $before, $price);
                    }
                }
            }

            return $result;
        }, 3);
    }

    /** Percentages are of the normal price or the vendor cost, rounded to the nearest halala. */
    private function priceByRule(Product $product, string $rule, int $value): ?int
    {
        $share = fn (int $amount, int $hundredths) => intdiv($amount * $hundredths + 5000, 10000);

        return match ($rule) {
            'percent_off' => $share($product->price, 10000 - $value),
            'percent_on' => $share($product->price, 10000 + $value),
            'amount_off' => $product->price - $value,
            'amount_on' => $product->price + $value,
            'cost_percent' => $product->vendor_cost ? $share($product->vendor_cost, 10000 + $value) : null,
            'fixed' => $value,
            'revert' => null,
        };
    }

    private function store(User $buyer, Product $product, ?int $before, ?int $price): void
    {
        $item = $this->items($buyer)->where('product_id', $product->id);
        if ($price === null) {
            $item->delete();
        } elseif ($before === null) {
            DB::table('buyer_product_prices')->insert([
                'company_id' => $buyer->company_id, 'user_id' => $buyer->id, 'product_id' => $product->id,
                'price' => $price, 'created_at' => now(), 'updated_at' => now(),
            ]);
        } else {
            $item->update(['price' => $price, 'updated_at' => now()]);
        }
        AdminAction::record('user.price_changed', $buyer, 'Changed the Muwrid price of '.$product->sku.'.', [
            'product' => ['id' => $product->id, 'sku' => $product->sku,
                'en' => $product->catalogText('name', 'en'), 'ar' => $product->catalogText('name', 'ar')],
            'regular' => $product->price, 'before' => ['price' => $before], 'after' => ['price' => $price],
        ]);
    }

    private function items(User $buyer): Builder
    {
        return DB::table('buyer_product_prices')->where([
            'buyer_product_prices.company_id' => $buyer->company_id, 'buyer_product_prices.user_id' => $buyer->id,
        ]);
    }
}
