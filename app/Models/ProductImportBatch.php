<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductImportBatch extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['file_path', 'checksum'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function rows(): HasMany
    {
        return $this->hasMany(ProductImportRow::class, 'batch_id');
    }
}
