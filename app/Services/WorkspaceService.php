<?php

namespace App\Services;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class WorkspaceService
{
    public const PERMISSIONS = ['view dashboard', 'browse marketplace', 'place orders', 'approve orders', 'manage team', 'manage roles', 'manage subscription', 'manage settings'];

    public function create(array $data, bool $requireVerification = false): User
    {
        $previous = getPermissionsTeamId();
        try {
            return DB::transaction(function () use ($data, $requireVerification) {
                $company = Company::create(['name' => $data['company'], 'trial_ends_at' => $requireVerification ? now() : now()->addDays(14)]);
                setPermissionsTeamId($company->id);
                foreach (self::PERMISSIONS as $p) {
                    Permission::findOrCreate($p, 'web');
                }
                $roles = [
                    'Owner' => self::PERMISSIONS,
                    'Manager' => ['view dashboard', 'browse marketplace', 'place orders', 'approve orders'],
                    'Buyer' => ['view dashboard', 'browse marketplace', 'place orders'],
                    'Viewer' => ['view dashboard', 'browse marketplace'],
                ];
                foreach ($roles as $name => $permissions) {
                    $role = Role::create(['name' => $name, 'guard_name' => 'web', 'company_id' => $company->id]);
                    $role->syncPermissions($permissions);
                }
                $user = $company->users()->create(collect($data)->only(['name', 'email', 'password'])->all());
                if ($requireVerification) {
                    $user->forceFill(['registration_verification_required' => true])->save();
                }
                $user->assignRole($requireVerification ? 'Buyer' : 'Owner');

                return $user;
            });
        } finally {
            setPermissionsTeamId($previous);
        }
    }
}
