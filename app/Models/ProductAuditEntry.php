<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductAuditEntry extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['old_value' => 'json', 'new_value' => 'json'];
    }
}
