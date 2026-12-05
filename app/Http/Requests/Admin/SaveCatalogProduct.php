<?php

namespace App\Http\Requests\Admin;

use App\Http\Controllers\Admin\ProductController;
use App\Services\CatalogRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCatalogProduct extends FormRequest
{
    public function rules(): array
    {
        return [
            ...CatalogRules::translationRules(false, 2000),
            'name' => 'required|string|max:200',
            'category' => 'required_without:category_ids|nullable|string|max:100',
            'sku' => ['required', 'string', 'max:100', Rule::unique('products')->ignore($this->route('product'))],
            'description' => 'required|string|max:2000',
            'price' => ['required', 'numeric', 'min:0.01', 'max:999999.99', 'regex:/\A\d+(?:\.\d{1,2})?\z/'],
            'unit' => 'required_without:unit_id|nullable|string|max:150',
            'stock_quantity' => 'sometimes|nullable|integer|min:0|max:4294967295',
            'unit_id' => ['sometimes', 'nullable', 'integer', Rule::exists('catalog_units', 'id')->withoutTrashed()],
            'illustration' => ['required', Rule::in(ProductController::ILLUSTRATIONS)],
            'color' => 'required|regex:/\A#[0-9a-fA-F]{6}\z/',
            'active' => 'required|boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=5000,max_height=5000',
            'remove_image' => 'sometimes|boolean',
            'brand_id' => ['sometimes', 'nullable', 'integer', Rule::exists('catalog_brands', 'id')->withoutTrashed()],
            'replace_categories' => 'sometimes|boolean',
            'category_ids' => 'sometimes|array|max:100',
            'category_ids.*' => ['required', 'integer', 'distinct', Rule::exists('catalog_categories', 'id')->withoutTrashed()],
        ];
    }

    public function attributes(): array
    {
        return CatalogRules::attributes() + ['category_ids.*' => __('catalog.category_ids')];
    }
}
