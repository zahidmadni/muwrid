<x-mail::message>
# {{ __('subscriptions.package_code_subject') }}

{{ __('email-layout.greeting') }}

<p>{{ __('email-layout.package_intro', ['company' => $companyName]) }}</p>

<x-mail::code>{{ $code }}</x-mail::code>

{{ __('subscriptions.package_code_expiry') }} {{ __('email-layout.code_security') }}

<p class="note">{{ __('email-layout.package_ignore') }}</p>
</x-mail::message>
