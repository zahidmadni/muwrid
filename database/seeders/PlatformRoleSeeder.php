<?php

namespace Database\Seeders;

use App\Services\PlatformAccess;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PlatformRoleSeeder extends Seeder
{
    /** Operations permission sets. Created once; later edits on the permission-sets screen are kept. */
    public static function staffRoles(): void
    {
        foreach (PlatformAccess::STAFF_ROLES as $name => [$description, $permissions]) {
            $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web', 'company_id' => PlatformAccess::TEAM_ID], ['description' => $description]);
            if ($role->wasRecentlyCreated) {
                $role->syncPermissions(['admin.access', ...$permissions]);
            }
        }
    }

    public function run(PlatformAccess $access): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::transaction(function () use ($access) {
            $access->registerPermissions();

            foreach (['Content Manager' => ['homepage.manage'], 'Product Manager' => PlatformAccess::PRODUCTS] as $name => $permissions) {
                $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web', 'company_id' => PlatformAccess::TEAM_ID]);

                if ($role->wasRecentlyCreated) {
                    $role->syncPermissions(['admin.access', ...$permissions]);
                }
            }
            self::staffRoles();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
