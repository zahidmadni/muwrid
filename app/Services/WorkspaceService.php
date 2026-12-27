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

    /** Roles that order through the buyer pages: Orders, Create order and Marketplace. */
    public const BUYER_PAGE_ROLES = ['Owner', 'Buyer'];

    /** Sign-ups become Buyers; pass a role to choose it directly. */
    public function create(array $data, bool $requireVerification = false, ?string $role = null): User
    {
        $previous = getPermissionsTeamId();
        try {
            return DB::transaction(function () use ($data, $requireVerification, $role) {
                $company = Company::create(['name' => $data['company'], 'trial_ends_at' => $requireVerification ? now() : now()->addDays(14)]);
                setPermissionsTeamId($company->id);
                foreach (self::PERMISSIONS as $p) {
                    Permission::findOrCreate($p, 'web');
                }
                $roles = [
                    'Owner' => self::PERMISSIONS,
                    'Manager' => ['view dashboard', 'browse marketplace', 'place orders', 'approve orders'],
                    // Sign-ups are Buyers, so they pay for their own plan.
                    'Buyer' => ['view dashboard', 'browse marketplace', 'place orders', 'manage subscription'],
                    'Viewer' => ['view dashboard', 'browse marketplace'],
                ];
                foreach ($roles as $name => $permissions) {
                    $created = Role::create(['name' => $name, 'guard_name' => 'web', 'company_id' => $company->id]);
                    $created->syncPermissions($permissions);
                }
                $user = $company->users()->create(collect($data)->only(['name', 'email', 'password'])->all());
                if ($requireVerification) {
                    $user->forceFill(['registration_verification_required' => true])->save();
                }
                $user->assignRole($role ?? ($requireVerification ? 'Buyer' : 'Owner'));

                return $user;
            });
        } finally {
            setPermissionsTeamId($previous);
        }
    }
}
