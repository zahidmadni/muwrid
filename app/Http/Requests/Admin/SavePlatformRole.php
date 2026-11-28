<?php

namespace App\Http\Requests\Admin;

use App\Services\PlatformAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePlatformRole extends FormRequest
{
    public function authorize(): bool
    {
        $role = $this->route('role');

        return $role
            ? $this->user()->can('manage-platform-role', $role)
            : $this->user()->can('permissions.manage');
    }

    public function rules(): array
    {
        $unique = Rule::unique('roles')->where('company_id', PlatformAccess::TEAM_ID)->where('guard_name', 'web');
        if ($role = $this->route('role')) {
            $unique->ignore($role);
        }

        return [
            'name' => ['required', 'string', 'max:60', $unique],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'string', 'distinct', Rule::in(array_merge(...array_values(PlatformAccess::DELEGABLE)))],
        ];
    }
}
