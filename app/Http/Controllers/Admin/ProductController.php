<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public const ILLUSTRATIONS = ['paper', 'coffee', 'cleaner', 'pens', 'keyboard', 'water', 'tissue', 'notebook', 'laptop'];

    public function index(Request $request)
    {
        $query = Product::latest();
        if ($request->filled('q')) {
            $term = '%'.$request->string('q').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('sku', 'like', $term)->orWhere('category', 'like', $term));
        }
        if (in_array($request->query('active'), ['0', '1'], true)) {
            $query->where('active', $request->boolean('active'));
        }

        return view('admin.products.index', ['products' => $query->paginate(15)->withQueryString()]);
    }

    public function create()
    {
        return view('admin.products.form', ['product' => new Product(['active' => true, 'color' => '#EDF2EA', 'illustration' => 'paper']), 'illustrations' => self::ILLUSTRATIONS]);
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', ['product' => $product, 'illustrations' => self::ILLUSTRATIONS]);
    }

    private function validated(Request $request, Product $product): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:200', 'category' => 'required|string|max:100', 'sku' => ['required', 'string', 'max:100', Rule::unique('products')->ignore($product->id)],
            'description' => 'required|string|max:2000', 'price' => ['required', 'numeric', 'min:0.01', 'max:999999.99', 'regex:/\A\d+(?:\.\d{1,2})?\z/'],
            'unit' => 'required|string|max:150', 'illustration' => ['required', Rule::in(self::ILLUSTRATIONS)], 'color' => 'required|regex:/\A#[0-9a-fA-F]{6}\z/',
            'active' => 'required|boolean', 'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048', 'remove_image' => 'sometimes|boolean',
        ]);
        $data['price'] = (int) round((float) $data['price'] * 100);
        unset($data['image'],$data['remove_image']);

        return $data;
    }

    public function store(Request $request)
    {
        return $this->save($request, new Product);
    }

    public function update(Request $request, Product $product)
    {
        return $this->save($request, $product);
    }

    private function save(Request $request, Product $product)
    {
        $data = $this->validated($request, $product);
        $created = ! $product->exists;
        $oldPath = $product->image_path;
        $newPath = null;
        if ($request->hasFile('image')) {
            $data['image_path'] = $newPath = $request->file('image')->store('products', 'public');
        } elseif ($request->boolean('remove_image')) {
            $data['image_path'] = null;
        }
        try {
            DB::transaction(function () use ($product, $data, $created) {
                $product->fill($data)->save();
                AdminAction::record($created ? 'product.created' : 'product.updated', $product, ($created ? 'Created ' : 'Updated ').$product->name.'.', ['active' => $product->active, 'price' => $product->price]);
            });
        } catch (\Throwable $exception) {
            if ($newPath) {
                Storage::disk('public')->delete($newPath);
            } throw $exception;
        }
        if ($oldPath && $oldPath !== $product->image_path) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()->route('admin.products.index')->with('success', $created ? __('Product created.') : __('Product updated.'));
    }

    public function destroy(Product $product)
    {
        if ($product->orders()->exists()) {
            return back()->with('error', __('This product appears in order history. Set it to inactive to remove it from the marketplace.'));
        }
        $path = $product->image_path;
        DB::transaction(function () use ($product) {
            AdminAction::record('product.deleted', $product, 'Deleted product '.$product->name.'.');
            $product->delete();
        });
        if ($path) {
            Storage::disk('public')->delete($path);
        }

        return back()->with('success', __('Product deleted.'));
    }
}
