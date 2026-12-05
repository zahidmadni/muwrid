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
            ->withCount(['users' => fn ($query) => $query->where('model_has_roles.company_id', PlatformAccess::TEAM_ID)])
            ->orderBy('name');
        if ($request->filled('q')) {
            $term = '%'.$request->string('q').'%';
            $roles->where(fn ($query) => $query->where('name', 'like', $term)->orWhere('description', 'like', $term));
        }

        return view('admin.platform-roles.index', [
            'roles' => $roles->paginate(10)->withQueryString(),
            'activity' => AdminAction::with('actor')->whereIn('action', [
                'platform_role.created', 'platform_role.updated', 'platform_role.assigned', 'platform_role.revoked', 'admin.granted',
            ])->latest('id')->limit(20)->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Role);
    }

    public function edit(Role $role): View
    {
        return $this->form($role->load('permissions'));
    }

    private function form(Role $role): View
    {
        return view('admin.platform-roles.form', ['role' => $role, 'groups' => PlatformAccess::DELEGABLE]);
    }

    public function store(SavePlatformRole $request, PlatformAccess $access): RedirectResponse
    {
        $access->registerPermissions();
        DB::transaction(function () use ($request) {
            $role = Role::create([...$request->safe()->only(['name', 'description']), 'guard_name' => 'web', 'company_id' => PlatformAccess::TEAM_ID]);
            $role->syncPermissions(['admin.access', ...$request->validated('permissions')]);
            DB::afterCommit(fn () => app(PermissionRegistrar::class)->forgetCachedPermissions());
            AdminAction::record('platform_role.created', $role, $role->name, ['permissions' => $request->validated('permissions')]);
        });

        return $this->saved();
    }

    public function update(SavePlatformRole $request, Role $role, PlatformAccess $access): RedirectResponse
    {
        DB::transaction(function () use ($request, $role, $access) {
            $locked = Role::lockForUpdate()->findOrFail($role->id);
            Gate::authorize('manage-platform-role', $locked);

            $before = ['name' => $locked->name, 'description' => $locked->description, 'permissions' => $locked->permissions->pluck('name')->all()];
            $locked->update($request->safe()->only(['name', 'description']));
            $permissions = ['admin.access', ...$request->validated('permissions')];
            $access->registerPermissions($permissions);
            $locked->syncPermissions($permissions);
            DB::afterCommit(fn () => app(PermissionRegistrar::class)->forgetCachedPermissions());
            AdminAction::record('platform_role.updated', $locked, $locked->name, [
                'before' => $before,
                'after' => ['name' => $locked->name, 'description' => $locked->description, 'permissions' => $request->validated('permissions')],
            ]);
        });

        return $this->saved();
    }

    public function assign(Request $request, Role $role): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255', 'exists:users,email'], 'assigned' => ['required', 'boolean']]);
        $user = DB::transaction(function () use ($role, $data) {
            $role = Role::lockForUpdate()->findOrFail($role->id);
            Gate::authorize('manage-platform-role', $role);
            $user = User::where('email', $data['email'])->lockForUpdate()->firstOrFail();
            $assigned = (bool) $data['assigned'];
            if ($assigned && ! $user->isEligibleForPlatformRole()) {
                throw ValidationException::withMessages(['email' => __('platform-access.staff_only_assignment')]);
            }
            if ($assigned && ! $user->is_active) {
                throw ValidationException::withMessages(['email' => __('Choose an active user.')]);
            }
            if ($user->hasRole($role) === $assigned) {
                return $user;
            }

            if ($assigned) {
                $user->assignRole($role);
            } else {
                $user->removeRole($role);
            }
            AdminAction::record($assigned ? 'platform_role.assigned' : 'platform_role.revoked', $role, $role->name, ['user_id' => $user->id]);

            return $user;
        });

        if ($request->boolean('return_to_user') && $request->user()->can('admin.users')) {
            return redirect()->route('admin.users.edit', $user)->with('success', __('Platform access updated.'));
        }

        return $this->saved();
    }

    private function saved(): RedirectResponse
    {
        return redirect()->route('admin.platform-roles.index')->with('success', __('Platform access updated.'));
    }
}
