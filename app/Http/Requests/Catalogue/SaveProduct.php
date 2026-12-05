<?php

namespace App\Http\Requests\Catalogue;

use App\Services\ProductCatalogue\ProductInput;
use App\Services\ProductCatalogue\ProductMedia;
use Illuminate\Foundation\Http\FormRequest;

class SaveProduct extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('editor_payload'))) {
            $payload = json_decode($this->input('editor_payload'), true);
            if (is_array($payload)) {
                $this->merge($payload);
            }
        }
    }

    public function authorize(): bool
    {
        if ($this->attributes->has('catalogueVendor')) {
            $product = $this->route('product');
            abort_if($product && $product->vendor_id !== $this->attributes->get('catalogueVendor')->id, 404);
            return $this->attributes->get('catalogueVendorRole') === 'admin';
        }

        $permissions = [
            'price' => 'catalogue.selling-price', 'vendor_cost' => 'catalogue.vendor-cost',
            'stock_quantity' => 'catalogue.stock', 'available' => 'catalogue.stock', 'variant_stock' => 'catalogue.stock',
        ];
        foreach ($permissions as $field => $permission) {
            if ($this->exists($field) && ! $this->user()->can($permission)) {
                return false;
            }
        }

        return ! $this->exists('variants') || ($this->user()->can('catalogue.selling-price')
            && $this->user()->can('catalogue.vendor-cost'));
    }

    public function rules(): array
    {
        return ProductInput::rules($this->attributes->has('catalogueVendor')) + [
            'submit' => 'sometimes|boolean',
            'draft' => $this->attributes->has('catalogueVendor') ? 'prohibited' : 'sometimes|boolean',
            'uploads' => 'sometimes|array|max:8',
            'uploads.*' => ProductMedia::IMAGE_RULE,
        ];
    }
}
