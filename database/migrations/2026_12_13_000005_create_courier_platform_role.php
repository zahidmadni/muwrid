<?php

use App\Services\PlatformAccess;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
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
            Permission::findOrCreate('pickups.collect', 'web');
            $role = Role::firstOrCreate(
                ['name' => 'Courier', 'guard_name' => 'web', 'company_id' => PlatformAccess::TEAM_ID],
                ['description' => 'Collects pickups assigned to them by the operations team.'],
            );
            $role->givePermissionTo('pickups.collect');
        } finally {
            setPermissionsTeamId($previous);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        $role = Role::where(['name' => 'Courier', 'guard_name' => 'web', 'company_id' => PlatformAccess::TEAM_ID])->first();
        if ($role && ! $role->users()->exists()) {
            $role->delete();
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
};
