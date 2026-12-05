<?php

namespace App\Http\Requests\Admin;

use App\Services\PlatformAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePlatformRole extends FormRequest
{
    public function rules(): array
    {
        $unique = Rule::unique('roles')->where('company_id', PlatformAccess::TEAM_ID)->where('guard_name', 'web');
        if ($role = $this->route('role')) {
            $unique->ignore($role);
        }

        return [
            'name' => ['required', 'string', 'max:60', $unique],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'string', 'distinct', Rule::in(array_merge(...array_values(PlatformAccess::DELEGABLE)))],
        ];
    }
}
