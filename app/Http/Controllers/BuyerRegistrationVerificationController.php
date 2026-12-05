<?php

namespace App\Http\Controllers;

use App\Services\BuyerRegistrationOtp;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;

class BuyerRegistrationVerificationController extends Controller
{
    public function show(Request $request, BuyerRegistrationOtp $otp)
    {
        if (! $request->user()->needsRegistrationVerification()) {
            return to_route('dashboard');
        }

        return response()->view('auth.verify-buyer', [
            'verification' => $otp->state($request->user()),
            'email' => $request->user()->email,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function verify(Request $request, BuyerRegistrationOtp $otp)
    {
        $data = $request->validate(['otp' => ['required', 'string', 'regex:/\A[0-9]{6}\z/']]);
        if (! $request->user()->needsRegistrationVerification()) {
            return $this->dashboard($request);
        }
        $result = $otp->verify($request->user(), $data['otp']);
        if ($result !== 'verified') {
            return $this->feedback($request, $otp, $result, 422);
        }

        $request->session()->regenerate();
        event(new Verified($request->user()->refresh()));
        $request->session()->flash('buyer_registration_welcome', [
            'resumeQuote' => (bool) $request->session()->pull('registration_resume_quote'),
        ]);

        return $this->dashboard($request);
    }

    public function resend(Request $request, BuyerRegistrationOtp $otp)
    {
        if (! $request->user()->needsRegistrationVerification()) {
            return $this->dashboard($request);
        }
        $result = $otp->issue($request->user());

        return $this->feedback($request, $otp, $result, match ($result) {
            'sent' => 200,
            'resend_limited' => 429,
            default => 503,
        });
    }

    private function dashboard(Request $request)
    {
        return $request->expectsJson()
            ? response()->json(['redirect' => route('dashboard')])->header('Cache-Control', 'no-store, private')
            : to_route('dashboard');
    }

    private function feedback(Request $request, BuyerRegistrationOtp $otp, string $result, int $status)
    {
        $message = __('buyer-verification.'.$result);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'state' => $otp->state($request->user()),
            ], $status)->header('Cache-Control', 'no-store, private');
        }

        return to_route('buyer.verification.show')->with($status === 200 ? 'success' : 'error', $message);
    }
}
