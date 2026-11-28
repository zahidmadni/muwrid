@props(['number' => null])
@php($number ??= app(App\Services\HomepageContent::class)->get()['settings']['whatsapp'])
@if($number)
    <a class="website-whatsapp" href="https://wa.me/{{ $number }}" aria-label="{{ __('Chat on WhatsApp') }}" title="{{ __('Chat on WhatsApp') }}">
        <svg aria-hidden="true" viewBox="0 0 24 24" width="27" height="27" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20.5 11.7a8.5 8.5 0 0 1-8.5 8.5 8.7 8.7 0 0 1-4.2-1.1L3 20.5l1.4-4.6a8.5 8.5 0 1 1 16.1-4.2Z"/>
            <path d="M8.3 8.2c-.7.9.1 3.1 1.8 4.7 1.6 1.6 3.6 2.3 4.6 1.7l1-1.1-2-1.1-.9.8a6 6 0 0 1-2.6-2.5l.7-.8-1.4-2.2-1.2.5Z"/>
        </svg>
    </a>
@endif
