<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\Company;
use App\Services\WorkspaceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(Request $request)
    {
        $query = Role::where('company_id', '>', 0)->with('permissions')->orderBy('company_id')->orderBy('name');
        if ($request->filled('company_id')) {
            $query->where('company_id', $request->integer('company_id'));
        }
        if ($request->filled('q')) {
            $query->where('name', 'like', '%'.$request->string('q').'%');
        }

        return view('admin.roles.index', ['roles' => $query->paginate(16)->withQueryString(), 'companies' => Company::orderBy('name')->get()->keyBy('id')]);
    }

    public function create()
    {
        return view('admin.roles.form', ['role' => new Role, 'companies' => Company::orderBy('name')->get(), 'permissions' => WorkspaceService::PERMISSIONS]);
    }

    private function editable(Role $role): void
    {
        abort_if(! $role->company_id || in_array($role->name, ['Owner', 'Admin']), 403, __('The platform Admin and workspace Owner roles are protected.'));
    }

    public function edit(Role $role)
    {
        $this->editable($role);

        return view('admin.roles.form', ['role' => $role->load('permissions'), 'companies' => Company::whereKey($role->company_id)->get(), 'permissions' => WorkspaceService::PERMISSIONS]);
    }

    private function rules(int $companyId, ?Role $role = null): array
    {
        $reserved = ['Owner', 'Admin'];
        if (! $role || ! in_array($role->name, ['Manager', 'Buyer', 'Viewer'])) {
            $reserved = [...$reserved, 'Manager', 'Buyer', 'Viewer'];
        }

        return ['name' => ['required', 'string', 'max:60', Rule::notIn($reserved), Rule::unique('roles')->where('company_id', $companyId)->where('guard_name', 'web')->ignore($role?->id)], 'permissions' => 'required|array|min:1', 'permissions.*' => ['required', Rule::in(WorkspaceService::PERMISSIONS)]];
    }

    public function store(Request $request)
    {
        $request->validate(['company_id' => 'required|integer|min:1|exists:companies,id']);
        $data = $request->validate($this->rules($request->integer('company_id')));
        DB::transaction(function () use ($request, $data) {
            $role = Role::create(['name' => $data['name'], 'guard_name' => 'web', 'company_id' => $request->integer('company_id')]);
            $role->syncPermissions($data['permissions']);
            AdminAction::record('role.created', $role, 'Created '.$role->name.' for workspace #'.$role->company_id.'.', ['permissions' => $data['permissions']]);
        });

        return redirect()->route('admin.roles.index', ['company_id' => $request->integer('company_id')])->with('success', __('Workspace role created.'));
    }

    public function update(Request $request, Role $role)
    {
        $this->editable($role);
        $data = $request->validate($this->rules($role->company_id, $role));
        if (in_array($role->name, ['Manager', 'Buyer', 'Viewer']) && $data['name'] !== $role->name) {
            return back()->withErrors(['name' => __('Built-in roles cannot be renamed.')]);
        }
        DB::transaction(function () use ($role, $data) {
            $role->update(['name' => $data['name']]);
            $role->syncPermissions($data['permissions']);
            AdminAction::record('role.updated', $role, 'Updated '.$role->name.' for workspace #'.$role->company_id.'.', ['permissions' => $data['permissions']]);
        });

        return redirect()->route('admin.roles.index', ['company_id' => $role->company_id])->with('success', __('Role permissions updated.'));
    }

    public function destroy(Role $role)
    {
        $this->editable($role);
        abort_if(in_array($role->name, ['Manager', 'Buyer', 'Viewer']), 403, __('Built-in roles cannot be deleted.'));
        if (DB::table('model_has_roles')->where('role_id', $role->id)->exists()) {
            return back()->with('error', __('Reassign users before deleting this role.'));
        }
        DB::transaction(function () use ($role) {
            AdminAction::record('role.deleted', $role, 'Deleted '.$role->name.' from workspace #'.$role->company_id.'.');
            $role->delete();
        });

        return back()->with('success', __('Role deleted.'));
    }
}
