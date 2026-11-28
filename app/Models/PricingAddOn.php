<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PricingAddOn extends Model
{
    protected $table = 'pricing_add_ons';

    protected $fillable = ['group_id', 'name_en', 'name_ar', 'price', 'price_type', 'published', 'position'];

    protected function casts(): array
    {
        return ['group_id' => 'integer', 'price' => 'integer', 'published' => 'boolean'];
    }
}
