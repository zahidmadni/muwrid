<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    public const STATUSES = ['active', 'inactive', 'suspended'];

    public const ATTACHMENTS = ['cr_document', 'premises_photo', 'logo'];

    protected $attributes = ['status' => 'active', 'portal_setup_pending' => false];

    protected $fillable = [
        'name_en', 'name_ar', 'mobile', 'commercial_registration', 'vat_number', 'city', 'country', 'city_id', 'country_id', 'address',
        'contact_role', 'whatsapp', 'business_email', 'latitude', 'longitude', 'cr_document', 'premises_photo',
        'logo', 'status', 'pickup_sla_minutes', 'internal_notes',
    ];

    protected function casts(): array
    {
        return ['portal_setup_pending' => 'boolean', 'performance_settings' => 'array'];
    }

    public function scopeEligibleForCatalogue(Builder $query): Builder
    {
        return $query->where('status', 'active')->where('portal_setup_pending', false)
            ->whereHas('account', fn ($account) => $account->where('is_active', true));
    }

    public function procurements(): HasMany
    {
        return $this->hasMany(Procurement::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(VendorUser::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
