<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    protected $fillable = [
        'name', 'code', 'address', 'active', 'country_id', 'city_id', 'contact_person', 'contact_mobile', 'email',
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function locations(): HasMany
    {
        return $this->hasMany(WarehouseLocation::class);
    }
}
