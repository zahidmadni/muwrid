<?php

namespace App\Http\Controllers;

use App\Models\AdminAction;
use App\Models\User;
use App\Services\BuyerRegistrationOtp;
use App\Services\WorkspaceService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    public function register(Request $request, WorkspaceService $workspaces, BuyerRegistrationOtp $otp)
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'company' => 'required|string|max:150', 'email' => 'required|email|max:255|unique:users', 'password' => ['required', 'confirmed', PasswordRule::min(8)->mixedCase()->numbers()], 'terms' => 'accepted']);
        $user = $workspaces->create($data, requireVerification: true);
        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        $request->session()->put('registration_resume_quote', $request->query('from') === 'quote');
        $result = $otp->issue($user);

        return to_route('buyer.verification.show')->with(
            $result === 'sent' ? 'success' : 'error',
            __('buyer-verification.'.$result),
        );
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'))) {
            return back()->withErrors(['email' => __('These credentials do not match our records.')])->onlyInput('email');
        }
        $request->session()->regenerate();

        $request->session()->forget('url.intended');

        return to_route($request->user()->needsRegistrationVerification() ? 'buyer.verification.show' : 'dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function forgot(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        Password::sendResetLink($request->only('email'));

        return back()->with('success', __('If an account exists for that email, a reset link has been sent.'));
    }

    public function reset(Request $request)
    {
        $data = $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', PasswordRule::min(8)->mixedCase()->numbers()]]);
        $status = Password::reset($data, function (User $user, string $password) {
            $temporary = $user->password_change_required;
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60), 'password_change_required' => false])->save();
            if ($temporary) {
                AdminAction::record('user.password_changed', $user, 'Replaced the temporary password.');
            }
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET ? redirect()->route('login')->with('success', __($status)) : back()->withErrors(['email' => __($status)]);
    }
}
