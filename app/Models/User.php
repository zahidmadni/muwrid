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

    protected $fillable = ['name', 'email', 'password', 'company_id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_active' => 'boolean'];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function assignedRoles()
    {
        return $this->morphToMany(Role::class, 'model', 'model_has_roles', 'model_id', 'role_id')->withPivot('company_id');
    }

    public function isPlatformAdmin(): bool
    {
        return $this->assignedRoles()->where('roles.name', PlatformAccess::ROLE)
            ->where('roles.guard_name', 'web')->where('roles.company_id', PlatformAccess::TEAM_ID)
            ->wherePivot('company_id', PlatformAccess::TEAM_ID)->exists();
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

    public function initials(): string
    {
        return collect(explode(' ', $this->name))->filter()->take(2)->map(fn ($s) => mb_substr($s, 0, 1))->join('');
    }
}
