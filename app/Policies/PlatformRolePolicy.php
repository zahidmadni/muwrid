<?php

namespace App\Policies;

use App\Models\User;
use App\Services\PlatformAccess;
use Spatie\Permission\Models\Role;

class PlatformRolePolicy
{
    public function manage(User $user, Role $role): bool
    {
        return getPermissionsTeamId() === PlatformAccess::TEAM_ID
            && (int) $role->company_id === PlatformAccess::TEAM_ID
            && $role->company_id !== null
            && $role->guard_name === 'web'
            && $role->name !== PlatformAccess::ROLE
            && $user->can('permissions.manage');
    }
}
