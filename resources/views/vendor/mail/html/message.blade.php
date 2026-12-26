<x-mail::layout>
@isset($preheader)
<x-slot:preheader>{{ $preheader }}</x-slot:preheader>
@endisset
{{ $slot }}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{{ $subcopy }}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset
<x-slot:footer>
<p class="footer-brand">{{ __('email-layout.brand') }}</p>
<p>{{ __('email-layout.tagline') }}</p>
<p>{{ __('email-layout.automated') }}</p>
<p>© {{ date('Y') }} {{ __('email-layout.brand') }}. {{ __('All rights reserved.') }}</p>
</x-slot:footer>
</x-mail::layout>
