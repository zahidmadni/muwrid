<?php

namespace Database\Seeders;

use App\Services\PlatformAccess;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PlatformRoleSeeder extends Seeder
{
    public function run(PlatformAccess $access): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::transaction(function () use ($access) {
            $access->registerPermissions();

            foreach (['Content Manager' => 'homepage.manage', 'Product Manager' => 'admin.products'] as $name => $permission) {
                $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web', 'company_id' => PlatformAccess::TEAM_ID]);

                if ($role->wasRecentlyCreated) {
                    $role->syncPermissions(['admin.access', $permission]);
                }
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
