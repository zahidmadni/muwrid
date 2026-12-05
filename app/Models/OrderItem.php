<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['discount_total' => 'integer', 'promotion_snapshot' => 'array'];
    }

    public function lineTotal(): int
    {
        return $this->price * $this->quantity - ($this->discount_total ?? 0);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
