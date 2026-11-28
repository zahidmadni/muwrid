<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SavePlatformRole;
use App\Models\AdminAction;
use App\Models\User;
use App\Services\PlatformAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PlatformRoleController extends Controller
{
    public function index(Request $request): View
    {
        $roles = Role::where('company_id', PlatformAccess::TEAM_ID)->where('guard_name', 'web')
            ->with('permissions')->withCount(['users' => fn ($query) => $query->where('model_has_roles.company_id', PlatformAccess::TEAM_ID)])
            ->orderBy('name');
        if ($request->filled('q')) {
            $roles->where('name', 'like', '%'.$request->string('q').'%');
        }

        return view('admin.platform-roles.index', [
            'roles' => $roles->paginate(12)->withQueryString(),
            'groups' => PlatformAccess::DELEGABLE,
            'activity' => AdminAction::with('actor')->whereIn('action', [
                'platform_role.created', 'platform_role.updated', 'platform_role.assigned', 'platform_role.revoked', 'admin.granted',
            ])->latest('id')->limit(20)->get(),
        ]);
    }

    public function store(SavePlatformRole $request, PlatformAccess $access): RedirectResponse
    {
        $access->registerPermissions();
        DB::transaction(function () use ($request) {
            $role = Role::create(['name' => $request->validated('name'), 'guard_name' => 'web', 'company_id' => PlatformAccess::TEAM_ID]);
            $role->syncPermissions(['admin.access', ...$request->validated('permissions')]);
            DB::afterCommit(fn () => app(PermissionRegistrar::class)->forgetCachedPermissions());
            AdminAction::record('platform_role.created', $role, $role->name, ['permissions' => $request->validated('permissions')]);
        });

        return $this->saved();
    }

    public function update(SavePlatformRole $request, Role $role): RedirectResponse
    {
        DB::transaction(function () use ($request, $role) {
            $locked = Role::lockForUpdate()->findOrFail($role->id);
            Gate::authorize('manage-platform-role', $locked);

            $before = ['name' => $locked->name, 'permissions' => $locked->permissions->pluck('name')->all()];
            $locked->update(['name' => $request->validated('name')]);
            $locked->syncPermissions(['admin.access', ...$request->validated('permissions')]);
            DB::afterCommit(fn () => app(PermissionRegistrar::class)->forgetCachedPermissions());
            AdminAction::record('platform_role.updated', $locked, $locked->name, [
                'before' => $before,
                'after' => ['name' => $locked->name, 'permissions' => $request->validated('permissions')],
            ]);
        });

        return $this->saved();
    }

    public function assign(Request $request, Role $role): RedirectResponse
    {
        Gate::authorize('manage-platform-role', $role);
        $data = $request->validate(['email' => ['required', 'email', 'max:255', 'exists:users,email'], 'assigned' => ['required', 'boolean']]);
        DB::transaction(function () use ($role, $data) {
            $role = Role::lockForUpdate()->findOrFail($role->id);
            Gate::authorize('manage-platform-role', $role);
            $user = User::where('email', $data['email'])->lockForUpdate()->firstOrFail();
            $assigned = (bool) $data['assigned'];
            if ($assigned && ! $user->is_active) {
                throw ValidationException::withMessages(['email' => __('Choose an active user.')]);
            }
            if ($user->hasRole($role) === $assigned) {
                return;
            }

            if ($assigned) {
                $user->assignRole($role);
            } else {
                $user->removeRole($role);
            }
            AdminAction::record($assigned ? 'platform_role.assigned' : 'platform_role.revoked', $role, $role->name, ['user_id' => $user->id]);
        });

        return $this->saved();
    }

    private function saved(): RedirectResponse
    {
        return redirect()->route('admin.platform-roles.index')->with('success', __('Platform access updated.'));
    }
}
