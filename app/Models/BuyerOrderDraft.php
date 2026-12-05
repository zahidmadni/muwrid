<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BuyerOrderDraft extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['details' => 'array', 'lines' => 'array', 'step' => 'integer'];
    }
}
