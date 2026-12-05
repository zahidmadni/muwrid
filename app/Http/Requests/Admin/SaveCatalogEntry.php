<?php

namespace App\Http\Requests\Admin;

use App\Services\CatalogRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCatalogEntry extends FormRequest
{
    public function rules(): array
    {
        return [
            ...CatalogRules::translationRules(true, 5000),
            'active' => $this->route('entry') ? 'sometimes|boolean' : 'required|boolean',
            'sort_order' => 'required|integer|min:0|max:1000000',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'remove_image' => 'sometimes|boolean',
            ...($this->route('kind') === 'categories' ? ['parent_id' => ['nullable', 'integer', Rule::exists('catalog_categories', 'id')->withoutTrashed()]] : []),
        ];
    }

    public function attributes(): array
    {
        return CatalogRules::attributes();
    }
}
