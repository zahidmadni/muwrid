<?php

namespace App\Services\Promotions;

use App\Models\Product;
use App\Models\PromotionalOffer;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class PromotionPricing
{
    public function __construct(private readonly OfferTargets $targets) {}

    public function offers(?User $buyer, bool $lock = false): Collection
    {
        if (! $buyer?->company_id) {
            return new Collection;
        }

        $offers = PromotionalOffer::withStatus('active')->orderBy('id')
            ->when($lock, fn ($query) => $query->lockForUpdate())->get()
            ->filter(fn (PromotionalOffer $offer) => $this->targets->buyer($buyer, $offer->audience)
                && ($offer->usage_limit === null || $offer->usage_count < $offer->usage_limit));

        if ($offers->isEmpty()) {
            return $offers;
        }
        $limited = $offers->filter(fn ($offer) => $offer->buyer_limit !== null);
        $uses = $limited->isEmpty() ? collect() : DB::table('promotional_offer_buyer_usage')
            ->where('buyer_id', $buyer->id)->whereIn('offer_id', $limited->modelKeys())
            ->when($lock, fn ($query) => $query->lockForUpdate())->pluck('uses', 'offer_id');

        return $offers->filter(fn ($offer) => $offer->buyer_limit === null || ($uses[$offer->id] ?? 0) < $offer->buyer_limit)
            ->sortBy([['priority', 'desc'], ['id', 'asc']])->values()
            ->each(function ($offer) {
                $targets = $offer->targets;
                $targets['categories'] = $this->targets->categories($targets['categories'] ?? []);
                $offer->targets = $targets;
            });
    }

    public function prices(iterable $products, array $quantities, Collection $offers): array
    {
        $base = 0;
        foreach ($products as $product) {
            $base += $product->price * ($quantities[$product->id] ?? 0);
        }
        $spent = [];
        $result = [];
        foreach ($products as $product) {
            $quantity = $quantities[$product->id] ?? 0;
            $net = $product->price * $quantity;
            $applied = [];
            foreach ($product->hasBuyerPrice ? [] : $offers as $offer) {
                $rules = $offer->rules;
                if (($offer->type === 'fixed' && ($rules['value'] ?? 0) > $product->price)
                    || ! $this->targets->matches($product, $offer->targets)
                    || ($applied && (empty($rules['stack']) || ! empty($rules['exclude_promoted'])))) {
                    continue;
                }
                $discount = self::discount($offer->type, $rules, $net, $quantity, $base);
                if (isset($rules['max_discount'])) {
                    $discount = min($discount, max(0, $rules['max_discount'] - ($spent[$offer->id] ?? 0)));
                }
                if ($discount === 0) {
                    continue;
                }
                $net -= $discount;
                $spent[$offer->id] = ($spent[$offer->id] ?? 0) + $discount;
                $applied[] = [
                    'id' => $offer->id, 'name' => $offer->catalogText('name'), 'type' => $offer->type,
                    'discount' => $discount, 'badge' => $offer->show_badge,
                ];
                if (empty($rules['stack']) || $net === 0) {
                    break;
                }
            }
            $result[$product->id] = [
                'net' => $net, 'discount' => $product->price * $quantity - $net, 'offers' => $applied,
            ];
        }

        return $result;
    }

    public static function discount(string $type, array $rules, int $net, int $quantity, int $cartValue): int
    {
        if ($quantity < max(1, $rules['min_qty'] ?? 1) || $cartValue < ($rules['min_order'] ?? 0)) {
            return 0;
        }
        $value = $rules['value'] ?? 0;
        $discount = match ($type) {
            'percentage', 'bulk' => self::proportion($net, $value, 10000),
            'fixed' => $value * $quantity,
            'special' => $net - $value * $quantity,
            'bogo' => ($bundle = ($rules['buy_qty'] ?? 0) + ($rules['free_qty'] ?? 0)) > 1
                ? self::proportion($net, intdiv($quantity, $bundle) * $rules['free_qty'], $quantity)
                : 0,
            default => 0,
        };

        return max(0, min($net, $discount));
    }

    private static function proportion(int $amount, int $numerator, int $denominator): int
    {
        return intdiv($amount, $denominator) * $numerator
            + intdiv(($amount % $denominator) * $numerator + intdiv($denominator, 2), $denominator);
    }

    // Checkout holds the matching offer rows until order creation and use accounting commit.
    public function redeem(User $buyer, array $lines): void
    {
        $used = [];
        foreach ($lines as $line) {
            foreach ($line['promotion']['offers'] ?? [] as $offer) {
                $used[$offer['id']] = true;
            }
        }
        foreach (array_keys($used) as $id) {
            PromotionalOffer::whereKey($id)->increment('usage_count');
            $key = ['offer_id' => $id, 'buyer_id' => $buyer->id];
            if (! DB::table('promotional_offer_buyer_usage')->where($key)->increment('uses')) {
                DB::table('promotional_offer_buyer_usage')->insert($key + ['uses' => 1]);
            }
        }
    }

    public function conditionalOffer(Product $product, Collection $offers, int $quantity, int $maximum): ?array
    {
        foreach ($product->hasBuyerPrice ? [] : $offers as $offer) {
            if (! $offer->show_badge || ! $this->targets->matches($product, $offer->targets)) {
                continue;
            }
            $rules = $offer->rules;
            $minimum = max($quantity, $rules['min_qty'] ?? 1, ($rules['buy_qty'] ?? 0) + ($rules['free_qty'] ?? 0));
            if ($product->price > 0 && isset($rules['min_order'])) {
                $minimum = max($minimum, (int) ceil($rules['min_order'] / $product->price));
            }
            if ($minimum <= $quantity || $minimum > $maximum
                || $this->preview($product, new Collection([$offer]), $minimum)['discount'] === 0) {
                continue;
            }

            return ['name' => $offer->catalogText('name'), 'quantity' => $minimum];
        }

        return null;
    }

    public function preview(Product $product, Collection $offers, int $quantity = 1): array
    {
        return $this->prices([$product], [$product->id => $quantity], $offers)[$product->id];
    }
}
