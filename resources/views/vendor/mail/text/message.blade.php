<x-mail::layout>
<x-slot:header>{{ __('email-layout.brand') }}</x-slot:header>
{{ $slot }}
@isset($subcopy)
<x-slot:subcopy>{{ $subcopy }}</x-slot:subcopy>
@endisset
<x-slot:footer>
{{ __('email-layout.automated') }}
© {{ date('Y') }} {{ __('email-layout.brand') }}. {{ __('All rights reserved.') }}
</x-slot:footer>
</x-mail::layout>
