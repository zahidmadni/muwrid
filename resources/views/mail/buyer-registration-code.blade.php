<x-mail::message>
# {{ __('buyer-verification.email_subject') }}

{{ __('buyer-verification.email_intro', ['minutes' => $minutes]) }}

<x-mail::panel>
<p dir="ltr" style="font-size: 28px; font-weight: 700; letter-spacing: 6px; text-align: center; margin: 0">{{ $code }}</p>
</x-mail::panel>

{{ __('buyer-verification.email_ignore') }}
</x-mail::message>
