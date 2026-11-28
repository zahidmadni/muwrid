<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\Company;
use App\Models\User;
use App\Services\WorkspaceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with('company', 'assignedRoles')->latest();
        if ($request->filled('q')) {
            $term = '%'.$request->string('q').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term));
        }
        if ($request->filled('company_id')) {
            $query->where('company_id', $request->integer('company_id'));
        }
        if (in_array($request->query('active'), ['0', '1'], true)) {
            $query->where('is_active', $request->boolean('active'));
        }

        return view('admin.users.index', ['users' => $query->paginate(15)->withQueryString(), 'companies' => Company::orderBy('name')->get(['id', 'name'])]);
    }

    private function form(User $user)
    {
        return view('admin.users.form', ['member' => $user, 'companies' => Company::orderBy('name')->get(['id', 'name']), 'workspaceRoles' => Role::where('company_id', '>', 0)->orderBy('name')->get()]);
    }

    public function create()
    {
        return $this->form(new User);
    }

    public function edit(User $user)
    {
        return $this->form($user->load('assignedRoles', 'company'));
    }

    public function store(Request $request, WorkspaceService $workspaces)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100', 'email' => 'required|email|max:255|unique:users',
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
            'new_company' => 'nullable|string|max:150', 'company_id' => 'nullable|required_without:new_company|exists:companies,id',
            'role' => ['nullable', 'required_without:new_company', Rule::exists('roles', 'id')->where('company_id', $request->integer('company_id'))->where('guard_name', 'web')],
        ]);
        DB::transaction(function () use ($data, $workspaces) {
            if (! empty($data['new_company'])) {
                $user = $workspaces->create([...$data, 'company' => $data['new_company']]);
            } else {
                $user = User::create(collect($data)->only(['name', 'email', 'password', 'company_id'])->all());
                $this->withWorkspace($user->company_id, fn () => $user->assignRole(Role::findOrFail($data['role'])));
            }
            AdminAction::record('user.created', $user, 'Created user '.$user->email.'.');
        });

        return redirect()->route('admin.users.index')->with('success', __('User created. Share their credentials securely.'));
    }

    public function update(Request $request, User $user)
    {
        $rules = ['name' => 'required|string|max:100', 'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)], 'password' => ['nullable', 'confirmed', Password::min(8)->mixedCase()->numbers()], 'is_active' => 'required|boolean'];
        if ($user->company_id) {
            $rules['role'] = ['required', Rule::exists('roles', 'id')->where('company_id', $user->company_id)->where('guard_name', 'web')];
        } else {
            $rules['role'] = 'prohibited';
        }
        $data = $request->validate($rules);
        if ($user->isPlatformAdmin() && ! $data['is_active']) {
            throw ValidationException::withMessages(['is_active' => __('Platform administrator accounts cannot be deactivated here.')]);
        }
        DB::transaction(function () use ($request, $user, $data) {
            // Lock the company to serialize owner reassignment and keep at least one Owner.
            if ($user->company_id) {
                Company::whereKey($user->company_id)->lockForUpdate()->firstOrFail();
                $role = Role::findOrFail($data['role']);
                $isOwner = $user->assignedRoles()->where('roles.company_id', $user->company_id)->where('name', 'Owner')->exists();
                if ($isOwner && $role->name !== 'Owner') {
                    $otherOwner = User::where('company_id', $user->company_id)->where('id', '!=', $user->id)->where('is_active', true)->whereHas('assignedRoles', fn ($q) => $q->where('roles.company_id', $user->company_id)->where('name', 'Owner'))->exists();
                    if (! $otherOwner) {
                        throw ValidationException::withMessages(['role' => __('Assign another active workspace Owner before changing this owner’s role.')]);
                    }
                }
                $this->withWorkspace($user->company_id, fn () => $user->unsetRelation('roles')->syncRoles($role));
            }
            $before = $user->only(['name', 'email', 'is_active']);
            $user->fill(collect($data)->only(['name', 'email'])->all());
            $user->forceFill(['is_active' => (bool) $data['is_active']]);
            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }
            if (! $data['is_active'] || ! empty($data['password'])) {
                $user->setRememberToken(Str::random(60));
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
            $user->save();
            if ($user->id === $request->user()->id && ! empty($data['password'])) {
                $request->session()->regenerate(true);
            }
            AdminAction::record('user.updated', $user, 'Updated user '.$user->email.'.', ['before' => $before, 'after' => $user->only(['name', 'email', 'is_active']), 'role_id' => $data['role'] ?? null, 'password_reset' => ! empty($data['password'])]);
        });

        return redirect()->route('admin.users.index')->with('success', __('User details and access updated.'));
    }

    public function destroy(User $user)
    {
        if ($user->isPlatformAdmin() || $user->assignedRoles()->where('name', 'Owner')->exists() || $user->id === auth()->id()) {
            return back()->with('error', __('Administrators and workspace owners are protected from deletion.'));
        }
        if ($user->company && $user->company->orders()->where('user_id', $user->id)->exists()) {
            return back()->with('error', __('This user has order history. Deactivate their account to retain purchasing records.'));
        }
        DB::transaction(function () use ($user) {
            AdminAction::record('user.deleted', $user, 'Deleted user '.$user->email.'.');
            // Detach all team memberships explicitly: model deletion scopes must not leave other teams behind.
            DB::table('model_has_roles')->where('model_type', $user->getMorphClass())->where('model_id', $user->id)->delete();
            DB::table('model_has_permissions')->where('model_type', $user->getMorphClass())->where('model_id', $user->id)->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete();
        });

        return back()->with('success', __('User deleted.'));
    }

    private function withWorkspace(int $companyId, callable $callback)
    {
        $previous = getPermissionsTeamId();
        setPermissionsTeamId($companyId);
        try {
            return $callback();
        } finally {
            setPermissionsTeamId($previous);
        }
    }
}
