<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class City extends Model
{
    public $timestamps = false;

    protected $fillable = ['name_en', 'name_ar', 'code', 'region_en', 'region_ar', 'country_id', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function isInUse(): bool
    {
        return Warehouse::where('city_id', $this->id)->exists()
            || DB::table('vendors')->where('city_id', $this->id)->exists();
    }
}
