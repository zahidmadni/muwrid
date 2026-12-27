<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $this->buyers()->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([Permission::findOrCreate('manage subscription', 'web')->id]));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $permission = Permission::where('name', 'manage subscription')->where('guard_name', 'web')->first();
        if ($permission) {
            $this->buyers()->each(fn (Role $role) => $role->permissions()->detach($permission->id));
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** The built-in Buyer role of every company. Company 0 is the platform itself. */
    private function buyers()
    {
        return Role::query()->where('name', 'Buyer')->where('guard_name', 'web')->where('company_id', '>', 0)->get();
    }
};
