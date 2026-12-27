<?php

namespace App\Services\ProductCatalogue;

use App\Models\AdminAction;
use App\Models\Product;
use App\Models\ProductChangeRequest;
use App\Models\ProductImage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class ProductDeletion
{
    /** Records that must keep their product. */
    private const HISTORY = ['order_items', 'stock_reservations', 'stock_movements', 'receiving_note_lines', 'picking_lines', 'vendor_return_lines'];

    /** @return Collection<int, Product> the products that can't be deleted */
    public static function inUse(Collection $products): Collection
    {
        $used = collect(self::HISTORY)->flatMap(fn ($table) => DB::table($table)->whereIn('product_id', $products->modelKeys())->distinct()->pluck('product_id'))->flip();

        return $products->filter(fn ($product) => $used->has($product->id))->values();
    }

    /** Deletes unused, locked products inside the caller's transaction and returns the image files to discard after it commits. */
    public static function delete(Collection $products): array
    {
        $ids = $products->modelKeys();
        $main = $products->pluck('image_path')->filter();
        $paths = $main->merge(ProductImage::whereIn('product_id', $ids)->pluck('path'))->unique();
        ProductChangeRequest::whereIn('product_id', $ids)->delete();
        ProductImage::whereIn('product_id', $ids)->delete();
        foreach ($products as $product) {
            AdminAction::record('product.deleted', $product, $product->catalogText('name'));
            $product->delete();
        }
        $shared = Product::whereIn('image_path', $paths)->pluck('image_path')->merge(ProductImage::whereIn('path', $paths)->pluck('path'));

        return ['main' => $main->unique()->diff($shared)->all(), 'gallery' => $paths->diff($main)->diff($shared)->all()];
    }

    /** Removes the files returned by delete(). */
    public static function discardFiles(array $files): void
    {
        array_map(ProductMedia::deleteProductImage(...), $files['main']);
        ProductMedia::discard(array_map(fn ($path) => ['path' => $path], $files['gallery']));
    }
}
