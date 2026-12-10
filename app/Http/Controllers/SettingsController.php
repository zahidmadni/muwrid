<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SettingsController extends Controller
{
    public function update(Request $request)
    {
        if (! $request->user()->company) {
            return $this->updateProfile($request);
        }
        $data = $request->validate(['name' => 'required|string|max:100', 'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($request->user()->id)], 'company' => 'required|string|max:150']);
        $request->user()->update(collect($data)->except('company')->all());
        if ($request->user()->can('manage settings')) {
            $request->user()->company->update(['name' => $data['company']]);
        }

        return back()->with('success', __('Your settings have been saved.'));
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $user->update($request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]));

        return back()->with('success', __('Your settings have been saved.'));
    }

    public function password(Request $request)
    {
        $data = $request->validate(['current_password' => 'required|current_password', 'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()]]);
        $request->user()->update(['password' => $data['password']]);
        $request->session()->regenerate();

        return back()->with('success', __('Password updated.'));
    }
}
