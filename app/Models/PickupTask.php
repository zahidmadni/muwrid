<?php

namespace App\Models;

use App\Services\PlatformAccess;
use Illuminate\Database\Eloquent\Model;

class PickupTask extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['destination' => 'array', 'origin' => 'array', 'contents' => 'array', 'assigned_at' => 'datetime', 'due_at' => 'datetime',
        'reassign_requested_at' => 'datetime', 'picked_up_at' => 'datetime', 'delivered_at' => 'datetime'];

    /** Statuses a courier still works on; also what the courier's pickup list shows. */
    public const COURIER_ACTIVE = ['assigned', 'accepted', 'picked_up', 'exception'];

    protected $hidden = ['origin', 'destination'];

    public function procurement()
    {
        return $this->belongsTo(Procurement::class);
    }

    public function vendorReturn()
    {
        return $this->belongsTo(VendorReturn::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /** Warehouse → customer delivery of a packed order. */
    public function isDelivery(): bool
    {
        return $this->direction === 'delivery';
    }

    /** Warehouse → vendor trip carrying a vendor return. */
    public function isReturn(): bool
    {
        return $this->direction === 'return';
    }

    /** Order number for display; return and replacement pickups may have no procurement. */
    public function orderNumber(): ?string
    {
        return $this->procurement?->order?->number ?? $this->order?->number;
    }

    public function courier()
    {
        return $this->belongsTo(User::class, 'courier_id');
    }

    public function events()
    {
        return $this->hasMany(PickupEvent::class)->orderBy('id');
    }

    public function shippingCompany()
    {
        return $this->belongsTo(ShippingCompany::class);
    }

    public function trackingLink(): ?string
    {
        return $this->tracking_url ?: $this->shippingCompany?->trackingLink($this->tracking_number);
    }

    public static function couriers()
    {
        return User::where('is_active', true)->whereNull('company_id')->doesntHave('vendor')->doesntHave('vendorMembership')
            ->whereHas('platformRoles', fn ($role) => $role->where('roles.name', '!=', PlatformAccess::ROLE)
                ->whereHas('permissions', fn ($permission) => $permission->where('name', 'pickups.collect')));
    }
}
