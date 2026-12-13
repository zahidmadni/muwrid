<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReceivingNoteLine extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['photo_path'];

    protected $casts = ['accept_excess' => 'boolean'];

    public const COUNTS = ['accepted', 'damaged', 'incorrect', 'missing', 'excess'];

    public function note()
    {
        return $this->belongsTo(ReceivingNote::class, 'receiving_note_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function location()
    {
        return $this->belongsTo(WarehouseLocation::class, 'warehouse_location_id');
    }

    public function hasDiscrepancy(): bool
    {
        return $this->damaged + $this->incorrect + $this->missing + $this->excess > 0;
    }

    /** Units that become saleable stock. */
    public function saleable(): int
    {
        return $this->accepted + ($this->accept_excess ? $this->excess : 0);
    }

    /** Units held back in quarantine; never saleable. */
    public function blocked(): int
    {
        return $this->damaged + $this->incorrect;
    }
}
