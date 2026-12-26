<?php

namespace App\Http\Controllers;

use App\Models\AdminAction;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class PasswordChangeController extends Controller
{
    public function show(Request $request)
    {
        if (! $request->user()->password_change_required) {
            return to_route('dashboard');
        }

        return response()->view('auth.change-password')->header('Cache-Control', 'no-store, private');
    }

    public function update(Request $request)
    {
        $user = $request->user();
        if (! $user->password_change_required) {
            return to_route('dashboard');
        }
        $data = $request->validate(['password' => [
            'bail', 'required', 'string', 'confirmed', Password::min(8)->mixedCase()->numbers(),
            function (string $attribute, mixed $value, Closure $fail) use ($user) {
                if (Hash::check($value, $user->password)) {
                    $fail(__('password-change.must_differ'));
                }
            },
        ]]);

        // The temporary password was known to someone else: drop every other sign-in made with it.
        DB::transaction(function () use ($request, $user, $data) {
            $user->forceFill([
                'password' => $data['password'], 'password_change_required' => false, 'remember_token' => Str::random(60),
            ])->save();
            DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
            AdminAction::record('user.password_changed', $user, 'Replaced the temporary password.');
        });
        $request->session()->regenerate(true);

        return to_route('dashboard')->with('success', __('Password updated.'));
    }
}
