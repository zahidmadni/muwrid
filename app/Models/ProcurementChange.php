<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcurementChange extends Model
{
    public const FIELDS = ['quantity', 'vendor_cost', 'ready_on'];

    protected $guarded = ['id'];

    protected $casts = ['reviewed_at' => 'datetime', 'auto_approved' => 'boolean'];

    protected static function booted(): void
    {
        static::saved(fn (ProcurementChange $change) => $change->procurement?->refreshStatus());
    }

    public function procurement()
    {
        return $this->belongsTo(Procurement::class);
    }

    public function item()
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function proposer()
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** Human-readable value: costs are stored in halalas. */
    public function display(?string $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return match ($this->field) {
            'vendor_cost' => number_format(((int) $value) / 100, 2),
            'ready_on' => \Illuminate\Support\Carbon::parse($value)->translatedFormat('d M Y'),
            default => $value,
        };
    }
}
