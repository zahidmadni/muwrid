@props(['compact' => false])

@php($targetLocale = app()->getLocale() === 'ar' ? 'en' : 'ar')
<form @class(['language-switcher', 'language-switcher-compact' => $compact]) method="POST" action="{{ route('language.switch', $targetLocale) }}">
    @csrf
    <input type="hidden" name="return_to" value="{{ request()->getRequestUri() }}">
    @if($compact)
        <button type="submit" class="language-switch" aria-label="{{ $targetLocale === 'ar' ? __('Switch to Arabic') : __('Switch to English') }}">
            <x-icon name="globe" size="17"/>
            <span>{{ strtoupper($targetLocale) }}</span>
        </button>
    @else
        <button type="submit" class="language-switch" lang="{{ $targetLocale }}" dir="{{ $targetLocale === 'ar' ? 'rtl' : 'ltr' }}" aria-label="{{ $targetLocale === 'ar' ? __('Switch to Arabic') : __('Switch to English') }}">{{ $targetLocale === 'ar' ? 'العربية' : 'English' }}</button>
    @endif
</form>
