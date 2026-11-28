<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PlatformAccess
{
    // Workspace IDs start at 1. Team 0 is reserved exclusively for platform administration.
    public const TEAM_ID = 0;

    public const ROLE = 'Admin';

    public const PERMISSIONS = [
        'admin.access', 'admin.view', 'admin.users', 'admin.products', 'admin.roles',
        'admin.orders', 'admin.subscriptions', 'permissions.manage', 'homepage.manage',
        'inquiries.manage',
    ];

    public const DELEGABLE = [
        'Website' => ['homepage.manage', 'inquiries.manage'],
        'Catalog' => ['admin.products'],
    ];

    public function registerPermissions(): void
    {
        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
    }

    public function grant(User $user): void
    {
        $previous = getPermissionsTeamId();
        try {
            setPermissionsTeamId(self::TEAM_ID);
            DB::transaction(function () use ($user) {
                $this->registerPermissions();
                $role = Role::firstOrCreate(['name' => self::ROLE, 'guard_name' => 'web', 'company_id' => self::TEAM_ID]);
                $role->syncPermissions(self::PERMISSIONS);
                $user->unsetRelation('roles')->unsetRelation('permissions')->assignRole($role);
            });
        } finally {
            setPermissionsTeamId($previous);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }
    }
}
