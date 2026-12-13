<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingCompany extends Model
{
    protected $fillable = ['name_en', 'name_ar', 'code', 'tracking_url', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function name(): string
    {
        return app()->isLocale('ar') ? $this->name_ar : $this->name_en;
    }

    public function trackingLink(?string $number): ?string
    {
        return $this->tracking_url && filled($number)
            ? str_replace('{number}', rawurlencode($number), $this->tracking_url)
            : null;
    }

    public function isInUse(): bool
    {
        return PickupTask::where('shipping_company_id', $this->id)->exists();
    }
}
