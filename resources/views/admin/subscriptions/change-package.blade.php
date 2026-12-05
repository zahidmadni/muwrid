@canany(['subscriptions.renew', 'subscriptions.change-plan'])
    @php
        $challenge = $packageChallenge;
        $hasChallenge = $challenge && $challenge->email === auth()->user()->email;
        $remaining = $hasChallenge ? max(0, $challenge->expires_at->timestamp - now()->timestamp) : 0;
        $verifying = $remaining > 0;
        $showVerification = $verifying && (session('open_subscription_package') || $errors->has('package_code'));
    @endphp

    <section class="subscription-dialog-section">
        @error('package_code')<p class="subscription-field-error" role="alert">{{ $message }}</p>@enderror

        @if($verifying)
            <div data-package-otp="{{ $remaining }}" @unless($showVerification) hidden @endunless>
            <dl class="subscription-otp-target">
                @if($challenge->package !== $challenge->original_plan)
                    <div>
                        <dt>{{ __('dashboard.subscription_plan') }}</dt>
                        <dd>{{ __($plans[$challenge->package]['name'] ?? $challenge->package) }}</dd>
                    </div>
                @endif
                @if($challenge->renew_until)
                    <div>
                        <dt>{{ __('subscriptions.renew_until') }}</dt>
                        <dd><bdi>{{ \Illuminate\Support\Carbon::parse($challenge->renew_until)->translatedFormat('d M Y') }}</bdi></dd>
                    </div>
                @endif
            </dl>
            <form method="POST" action="{{ route('admin.subscriptions.change-plan', $company) }}" class="form-stack" data-otp-verify @if(!$remaining) hidden @endif>
                @csrf
                @method('PATCH')
                <label class="subscription-otp-label">{{ __('subscriptions.package_code_label') }}
                    <span class="subscription-otp">
                    <input class="subscription-code-input" type="text" name="package_code" dir="ltr" inputmode="numeric" autocomplete="one-time-code"
                        minlength="4" maxlength="4" pattern="[0-9]{4}" required>
                    <span class="subscription-otp-slots" aria-hidden="true" hidden><span></span><span></span><span></span><span></span></span>
                    </span>
                </label>
                <div class="subscription-otp-timer" data-otp-countdown>
                    <span class="subscription-timer-ring" aria-hidden="true"><x-icon name="clock" size="13"/></span>
                    <span>{{ __('subscriptions.package_code_timer') }}</span>
                    <bdi data-otp-time></bdi>
                </div>
                <div class="subscription-dialog-footer subscription-otp-actions">
                    <button type="button" class="btn btn-light" data-dialog-close>{{ __('dashboard.cancel') }}</button>
                    <button class="btn btn-primary"><x-icon name="shield" size="17"/> {{ __('subscriptions.verify_package') }}</button>
                </div>
            </form>
            @error('package')<p class="subscription-field-error" role="alert">{{ $message }}</p>@enderror

            </div>
        @endif
            <form method="POST" action="{{ route('admin.subscriptions.package-code', $company) }}" class="form-stack" data-otp-resend @if($showVerification) hidden @endif>
                @csrf
                <input type="hidden" name="start_fresh" value="{{ old('start_fresh', 0) }}">
                <div class="subscription-dialog-fields">
                @can('subscriptions.change-plan')
                    @if($company->stripe_subscription_id)
                        <p>{{ __('dashboard.use_the_billing_portal_to_change_a_stripe_connected_plan') }}</p>
                    @else
                <label><span class="subscription-field-heading"><x-icon name="box" size="15"/> {{ __('dashboard.subscription_plan') }}</span>
                    <span class="subscription-package-select">
                        <select name="package" data-current-package="{{ $company->plan }}" required>
                            @foreach($plans as $key => $plan)
                                <option value="{{ $key }}" @selected(old('package', $showVerification ? $challenge->package : $company->plan) === $key)>{{ __($plan['name']) }}</option>
                            @endforeach
                        </select>
                    </span>
                    @error('package')<span class="subscription-field-error" role="alert">{{ $message }}</span>@enderror
                </label>
                    @endif
                @endcan
                @can('subscriptions.renew')
                    @if($company->is_suspended)
                        <p>{{ __('subscriptions.restore_before_renewing') }}</p>
                    @else
                        <label><span class="subscription-field-heading"><x-icon name="calendar" size="15"/> {{ __('subscriptions.renew_until') }}</span>
                            <input type="date" name="renew_until" value="{{ old('renew_until', $showVerification ? $challenge->renew_until : '') }}">
                            @if($company->access_granted_until?->isFuture())
                                <small>{{ __('subscriptions.extended_until', ['date' => $company->access_granted_until->translatedFormat('d M Y')]) }}</small>
                            @endif
                            @error('renew_until')<span class="subscription-field-error" role="alert">{{ $message }}</span>@enderror
                        </label>
                    @endif
                @endcan
                </div>
                <label>{{ __('dashboard.reason_for_this_change') }}
                    <textarea name="package_reason" rows="2" required minlength="5" maxlength="500">{{ old('package_reason', $showVerification ? $challenge->reason : '') }}</textarea>
                    @error('package_reason')<span class="subscription-field-error" role="alert">{{ $message }}</span>@enderror
                </label>
                <div class="subscription-dialog-footer subscription-dialog-edit-actions">
                    <button type="button" class="btn btn-light" data-dialog-close>{{ __('dashboard.cancel') }}</button>
                    <button class="btn btn-primary" data-otp-send-label="{{ __('subscriptions.send_package_code') }}">{{ __($hasChallenge && !$verifying ? 'subscriptions.resend_package_code' : 'subscriptions.send_package_code') }}</button>
                </div>
            </form>
    </section>
@endcanany
