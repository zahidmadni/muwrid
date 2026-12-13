<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendorReturnLine extends Model
{
    protected $guarded = ['id'];

    public function vendorReturn()
    {
        return $this->belongsTo(VendorReturn::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
