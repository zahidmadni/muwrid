<?php

namespace App\Http\Controllers;

use App\Services\WorkspaceService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(Request $request)
    {
        return view('dashboard.roles', ['roles' => Role::where('company_id', $request->user()->company_id)->with('permissions')->get(), 'permissions' => WorkspaceService::PERMISSIONS]);
    }

    private function rules(Request $request, ?Role $role = null): array
    {
        return ['name' => ['required', 'string', 'max:60', Rule::notIn(['Admin', 'Owner', 'Manager', 'Buyer', 'Viewer']), Rule::unique('roles')->where('company_id', $request->user()->company_id)->ignore($role?->id)], 'permissions' => 'required|array|min:1', 'permissions.*' => ['required', Rule::in(WorkspaceService::PERMISSIONS)]];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules($request));
        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web', 'company_id' => $request->user()->company_id]);
        $role->syncPermissions($data['permissions']);

        return back()->with('success', __('Custom role created. You can now assign it to your team.'));
    }

    public function update(Request $request, Role $role)
    {
        abort_unless($role->company_id === $request->user()->company_id, 404);
        abort_if(in_array($role->name, ['Owner', 'Manager', 'Buyer', 'Viewer']), 403, __('Built-in roles are protected. Create a custom role instead.'));
        $data = $request->validate($this->rules($request, $role));
        $role->update(['name' => $data['name']]);
        $role->syncPermissions($data['permissions']);

        return back()->with('success', __('Role updated.'));
    }

    public function destroy(Request $request, Role $role)
    {
        abort_unless($role->company_id === $request->user()->company_id, 404);
        abort_if(in_array($role->name, ['Owner', 'Manager', 'Buyer', 'Viewer']), 403);
        if ($role->users()->exists()) {
            return back()->with('error', __('Reassign the members using this role before deleting it.'));
        }
        $role->delete();

        return back()->with('success', __('Role deleted.'));
    }
}
