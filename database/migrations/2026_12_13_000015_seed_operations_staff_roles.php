<?php

use App\Services\PlatformAccess;
use Database\Seeders\PlatformRoleSeeder;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $previous = getPermissionsTeamId();
        setPermissionsTeamId(PlatformAccess::TEAM_ID);
        try {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            app(PlatformAccess::class)->registerPermissions();
            // The full-access Admin role gets the new permissions too.
            Role::where(['name' => PlatformAccess::ROLE, 'guard_name' => 'web', 'company_id' => PlatformAccess::TEAM_ID])->first()
                ?->givePermissionTo(['pickups.manage', ...PlatformAccess::ORDERS]);
            PlatformRoleSeeder::staffRoles();
        } finally {
            setPermissionsTeamId($previous);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        foreach (array_keys(PlatformAccess::STAFF_ROLES) as $name) {
            $role = Role::where(['name' => $name, 'guard_name' => 'web', 'company_id' => PlatformAccess::TEAM_ID])->first();
            if ($role && ! $role->users()->exists()) {
                $role->delete();
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
