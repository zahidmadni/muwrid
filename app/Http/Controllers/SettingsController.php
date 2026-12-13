<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\UploadStorage;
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

    public function avatar(Request $request)
    {
        $request->validate(['avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);
        $user = $request->user();
        $old = $user->avatar_path;
        $user->forceFill(['avatar_path' => UploadStorage::storePublic($request->file('avatar'), 'avatars')])->save();
        UploadStorage::delete($old);

        return back()->with('success', __('dashboard.profile_photo_updated'));
    }

    public function removeAvatar(Request $request)
    {
        $user = $request->user();
        if ($user->avatar_path) {
            UploadStorage::delete($user->avatar_path);
            $user->forceFill(['avatar_path' => null])->save();
        }

        return back()->with('success', __('dashboard.profile_photo_removed'));
    }

    public function password(Request $request)
    {
        $data = $request->validate(['current_password' => 'required|current_password', 'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()]]);
        $request->user()->update(['password' => $data['password']]);
        $request->session()->regenerate();

        return back()->with('success', __('Password updated.'));
    }
}
