<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
@if(app()->getLocale() === 'ar')
    <link rel="stylesheet" href="{{ asset('css/rtl.css') }}?v={{ filemtime(public_path('css/rtl.css')) }}">
@endif
<script src="{{ asset('js/success-toast.js') }}?v={{ filemtime(public_path('js/success-toast.js')) }}" defer></script>
<x-searchable-select/>
