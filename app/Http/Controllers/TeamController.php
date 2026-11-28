<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class TeamController extends Controller
{
    public function index(Request $request)
    {
        return view('dashboard.team', ['members' => $request->user()->company->users()->with('roles')->get(), 'roles' => Role::where('company_id', $request->user()->company_id)->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'email' => 'required|email|max:255|unique:users', 'password' => ['required', Password::min(8)->mixedCase()->numbers()], 'role' => ['required', Rule::exists('roles', 'id')->where('company_id', $request->user()->company_id)->whereNot('name', 'Owner')]]);
        DB::transaction(function () use ($request, $data) {
            $user = $request->user()->company->users()->create(collect($data)->except('role')->all());
            $user->assignRole(Role::findOrFail($data['role']));
        });

        return back()->with('success', __('Team member created. Share their temporary password securely.'));
    }

    public function update(Request $request, User $member)
    {
        abort_unless($member->company_id === $request->user()->company_id, 404);
        abort_if($member->hasRole('Owner') || $member->id === $request->user()->id, 403, __('The workspace owner and your own role cannot be changed.'));
        $data = $request->validate(['role' => ['required', Rule::exists('roles', 'id')->where('company_id', $request->user()->company_id)->whereNot('name', 'Owner')]]);
        $member->syncRoles(Role::findOrFail($data['role']));

        return back()->with('success', __('Team role updated.'));
    }
}
