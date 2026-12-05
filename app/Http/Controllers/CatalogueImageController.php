<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ProductCatalogue\ProductMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CatalogueImageController extends Controller
{
    public function store(Request $request, Product $product)
    {
        $this->assertOwned($request, $product);
        if ($request->attributes->has('catalogueVendor')) {
            abort_unless($request->attributes->get('catalogueVendorRole') === 'admin', 403);
            abort_if($product->approval_status === 'pending', 409);
        }
        $data = $request->validate([
            'image' => ProductMedia::IMAGE_RULE,
        ]);
        $images = [ProductMedia::stage($data['image'])];

        try {
            $record = DB::transaction(function () use ($request, $product, $images) {
                $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
                abort_if($request->attributes->has('catalogueVendor') && $locked->approval_status === 'pending', 409);
                return ProductMedia::attach($locked, $request->user(), $images)[0];
            });
        } catch (\Throwable $exception) {
            ProductMedia::discard($images);
            throw $exception;
        }

        return response()->json(['id' => $record], 201);
    }

    public function show(Request $request, Product $product, int $image)
    {
        $this->assertOwned($request, $product);

        return $this->file($product, $image);
    }

    public function published(Product $product, int $image)
    {
        $product = Product::visibleToCustomers()->findOrFail($product->id);
        abort_unless(in_array($image, $product->gallery_ids ?? [], true), 404);

        return $this->file($product, $image);
    }

    private function file(Product $product, int $image)
    {
        $record = ProductImage::where('product_id', $product->id)->findOrFail($image);
        return ProductMedia::response($record);
    }

    private function assertOwned(Request $request, Product $product): void
    {
        $vendor = $request->attributes->get('catalogueVendor');
        abort_if($vendor && $product->vendor_id !== $vendor->id, 404);
    }
}
