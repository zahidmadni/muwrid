<x-mail::message>
<x-slot:preheader>{{ __('buyer-verification.email_intro', ['minutes' => $minutes]) }}</x-slot:preheader>
# {{ __('buyer-verification.title') }}

{{ __('email-layout.greeting') }}

{{ __('buyer-verification.email_intro', ['minutes' => $minutes]) }}

<x-mail::code>{{ $code }}</x-mail::code>

{{ __('email-layout.code_security') }}

<p class="note">{{ __('buyer-verification.email_ignore') }}</p>
</x-mail::message>
