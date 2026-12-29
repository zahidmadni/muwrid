<?php

namespace App\Models;

use App\Services\PlatformAccess;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable;

    protected $attributes = ['is_active' => true];

    protected $fillable = ['name', 'email', 'password', 'company_id', 'mobile', 'address'];

    protected $hidden = ['password', 'temporary_password', 'remember_token', 'catalogue_preferences'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'registration_verification_required' => 'boolean', 'password_change_required' => 'boolean', 'password' => 'hashed', 'temporary_password' => 'encrypted', 'is_active' => 'boolean', 'catalogue_preferences' => 'array'];
    }

    protected static function booted(): void
    {
        // The readable copy never outlives the temporary password it belongs to.
        static::saving(function (User $user) {
            if ($user->hasTemporaryPassword()
                && (! $user->password_change_required || ($user->isDirty('password') && ! $user->isDirty('temporary_password')))) {
                $user->temporary_password = null;
            }
        });
    }

    /** True while staff can still look up the password they gave this customer. */
    public function hasTemporaryPassword(): bool
    {
        return isset($this->attributes['temporary_password']);
    }

    public function needsRegistrationVerification(): bool
    {
        return $this->registration_verification_required && $this->email_verified_at === null;
    }

    public function vendor(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Vendor::class);
    }

    public function vendorMembership(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(VendorUser::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function assignedRoles()
    {
        return $this->morphToMany(Role::class, 'model', 'model_has_roles', 'model_id', 'role_id')->withPivot('company_id');
    }

    public function isVendorAccount(): bool
    {
        return $this->vendor()->exists() || $this->vendorMembership()->exists();
    }

    /** Route name for the public site's "Your workspace" link. */
    public function workspaceRouteName(): string
    {
        return $this->canAccessPlatform() || $this->isVendorAccount() || $this->isCourier() ? 'dashboard' : 'marketplace';
    }

    public function isEligibleForPlatformRole(): bool
    {
        return $this->company_id === null
            && ! $this->vendor()->exists()
            && ! $this->vendorMembership()->exists();
    }

    public function platformRoles()
    {
        return $this->assignedRoles()
            ->where('roles.guard_name', 'web')
            ->where('roles.company_id', PlatformAccess::TEAM_ID)
            ->wherePivot('company_id', PlatformAccess::TEAM_ID);
    }

    public function isPlatformAdmin(): bool
    {
        return $this->platformRoles()->where('roles.name', PlatformAccess::ROLE)->exists();
    }

    public function canAccessPlatform(): bool
    {
        $previous = getPermissionsTeamId();
        setPermissionsTeamId(PlatformAccess::TEAM_ID);
        $this->unsetRelation('roles')->unsetRelation('permissions');

        try {
            return $this->can('admin.access');
        } finally {
            setPermissionsTeamId($previous);
            $this->unsetRelation('roles')->unsetRelation('permissions');
        }
    }

    /**
     * The shared /orders pages show a company's own orders to anyone who buys for that company,
     * including platform staff who also belong to one. Staff reach every order under /order-fulfillment.
     */
    public function usesBuyerOrders(): bool
    {
        if ($this->company_id === null || $this->isVendorAccount()) {
            return false;
        }
        if (! $this->canAccessPlatform()) {
            return true;
        }
        $previous = getPermissionsTeamId();
        setPermissionsTeamId($this->company_id);
        $this->unsetRelation('roles')->unsetRelation('permissions');

        try {
            return $this->can('view dashboard');
        } finally {
            setPermissionsTeamId($previous);
            $this->unsetRelation('roles')->unsetRelation('permissions');
        }
    }

    /**
     * Platform staff whose only job is collecting pickups: they get the courier sidebar and
     * land on their pickup list instead of the admin overview.
     */
    public function isCourier(): bool
    {
        if ($this->company_id !== null || $this->isVendorAccount()) {
            return false;
        }
        $previous = getPermissionsTeamId();
        setPermissionsTeamId(PlatformAccess::TEAM_ID);
        $this->unsetRelation('roles')->unsetRelation('permissions');

        try {
            return $this->can('pickups.collect') && ! $this->isPlatformAdmin()
                && ! $this->canAny(['admin.view', 'admin.orders', 'admin.users', 'admin.products', 'homepage.manage', 'inquiries.manage', 'catalog.products.view', 'warehouse.receive', 'pickups.manage', ...PlatformAccess::ORDERS]);
        } finally {
            setPermissionsTeamId($previous);
            $this->unsetRelation('roles')->unsetRelation('permissions');
        }
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? \App\Services\UploadStorage::url($this->avatar_path) : null;
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))->filter()->take(2)->map(fn ($s) => mb_substr($s, 0, 1))->join('');
    }
}
