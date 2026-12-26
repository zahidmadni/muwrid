<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use App\Services\Promotions\PromotionPricing;
use App\Services\ProductCatalogue\CatalogueTotals;
use Illuminate\Validation\ValidationException;

final class BuyerOrderPricing
{
    public const MAX_LINES = 100;

    public const MAX_QUANTITY = 1000000;

    public function __construct(private readonly PromotionPricing $promotions, private readonly BuyerPrices $buyerPrices) {}

    /** The price of one unit after promotions. */
    public static function unitPrice(Product $product, ?array $promotion, int $quantity): int
    {
        return ! empty($promotion['discount']) ? intdiv($promotion['net'] + intdiv($quantity, 2), $quantity) : $product->price;
    }

    public function product(Product $product, bool $requiresStock, ?array $promotion = null, int $quantity = 1): array
    {
        return [
            'id' => $product->id,
            'name' => $product->catalogText('name'),
            'sku' => $product->sku,
            'image' => $product->catalogueThumbnailUrl(),
            'unit' => $product->catalogUnit?->catalogText('name') ?? $product->unit,
            'price' => self::unitPrice($product, $promotion, $quantity),
            'basePrice' => $product->price,
            'promotion' => ! empty($promotion['discount']) ? $promotion : null,
            'minimum' => max(1, $product->minimum_order),
            'maximum' => $requiresStock ? min(self::MAX_QUANTITY, (int) $product->stock_quantity) : self::MAX_QUANTITY,
        ];
    }

    public function quote(array $lines, bool $lock = false, ?User $buyer = null): array
    {
        $quantities = array_column($lines, 'quantity', 'id');
        ksort($quantities);
        $requiresStock = CatalogueTotals::requiresStock();
        $products = $quantities === [] ? collect() : Product::visibleToCustomers()
            ->with(['catalogUnit:id,translations', 'galleryImages', 'categories:id'])
            ->whereKey(array_keys($quantities))
            ->orderBy('id')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get()
            ->keyBy('id');
        $this->buyerPrices->apply($products, $buyer, $lock);

        $errors = [];
        $validProducts = [];
        $result = [];
        foreach ($lines as $line) {
            $product = $products->get($line['id']);
            $quantity = (int) $line['quantity'];
            if ($product === null) {
                $errors[$line['id']] = __('buyer-order-create.unavailable');
                $result[] = ['id' => $line['id'], 'quantity' => $quantity, 'product' => null];

                continue;
            }
            if (! CatalogueTotals::quantityAvailable($product, $quantity, $requiresStock)) {
                $errors[$product->id] = __('product-workflow.quantity_unavailable');
            } else {
                $validProducts[$product->id] = $product;
            }
            $result[] = ['id' => $product->id, 'quantity' => $quantity, 'product' => $this->product($product, $requiresStock)];
        }
        ksort($validProducts);
        $offers = $validProducts ? $this->promotions->offers($buyer, $lock) : new \Illuminate\Database\Eloquent\Collection;
        $prices = $this->promotions->prices($validProducts, $quantities, $offers);
        foreach ($result as &$line) {
            if (! isset($prices[$line['id']])) {
                continue;
            }
            $price = $prices[$line['id']];
            $line['total'] = $price['net'];
            $line['promotion'] = $price;
            $line['product'] = $this->product($validProducts[$line['id']], $requiresStock, $price, $line['quantity']);
        }
        unset($line);
        $totals = CatalogueTotals::calculate($validProducts, $quantities, $prices);
        if ($totals['total'] > 4294967295) {
            $errors['total'] = __('buyer-order-create.total_limit');
        }
        $fingerprint = hash('sha256', json_encode(
            $products->map(fn (Product $product) => [
                $quantities[$product->id], $product->price, $product->vat_basis_points, $prices[$product->id] ?? null,
            ])->all(),
            JSON_THROW_ON_ERROR,
        ));

        return [
            'lines' => $result, 'totals' => $totals, 'errors' => (object) $errors, 'fingerprint' => $fingerprint,
        ];
    }

    public function saveItems(\App\Models\Order $order, array $lines, User $buyer): void
    {
        $order->items()->createMany(array_map(fn (array $line) => [
            'product_id' => $line['id'], 'name' => $line['product']['name'],
            'quantity' => $line['quantity'], 'price' => $line['product']['basePrice'],
            'discount_total' => $line['promotion']['discount'] ?? 0,
            'promotion_snapshot' => $line['promotion']['offers'] ?: null,
        ], $lines));
        $this->promotions->redeem($buyer, $lines);
        app(StockRouting::class)->route($order);
        app(ProcurementReminders::class)->start($order);
    }

    public function import(array $rows): array
    {
        $products = Product::visibleToCustomers()->whereIn('sku', array_column($rows, 'sku'))->get()->keyBy(
            fn (Product $product) => mb_strtolower($product->sku)
        );
        $lines = [];
        $errors = [];
        $seen = [];
        $requiresStock = CatalogueTotals::requiresStock();
        foreach ($rows as $row => $line) {
            $sku = mb_strtolower($line['sku']);
            $product = $products->get($sku);
            if (isset($seen[$sku])) {
                $errors[] = __('buyer-order-create.file_duplicate', ['row' => $row]);
            } elseif ($product === null || ! CatalogueTotals::quantityAvailable($product, $line['quantity'], $requiresStock)) {
                $errors[] = __('buyer-order-create.file_unavailable', ['row' => $row]);
            } else {
                $lines[] = ['id' => $product->id, 'quantity' => $line['quantity']];
            }
            $seen[$sku] = true;
        }
        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => $errors]);
        }

        return $lines;
    }
}
