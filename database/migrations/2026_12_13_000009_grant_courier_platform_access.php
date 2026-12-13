<?php

use App\Services\PlatformAccess;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Every platform permission set carries admin.access (PlatformRoleController adds it), and
 * the app treats that permission as "platform staff". The seeded Courier set was created
 * without it, so couriers fell through to the buyer workspace and hit "no workspace".
 */
return new class extends Migration
{
    public function up(): void
    {
        $previous = getPermissionsTeamId();
        setPermissionsTeamId(PlatformAccess::TEAM_ID);
        try {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            Permission::findOrCreate('admin.access', 'web');
            Role::where(['guard_name' => 'web', 'company_id' => PlatformAccess::TEAM_ID])
                ->where('name', '!=', PlatformAccess::ROLE)
                ->whereHas('permissions', fn ($query) => $query->where('name', 'pickups.collect'))
                ->get()->each(fn (Role $role) => $role->givePermissionTo('admin.access'));
        } finally {
            setPermissionsTeamId($previous);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        // Platform permission sets are expected to carry admin.access; nothing to undo.
    }
};
