@extends('layouts.admin')

@section('title', $title)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-catalog.css') }}?v={{ filemtime(public_path('css/admin-catalog.css')) }}">
@endpush

@push('scripts')
    @vite('resources/js/admin-catalog.js')
@endpush

@section('content')
    <div class="page-heading">
        <div>
            @if($catalog['standalone'] && $catalog['permissions']['view'])
                <a class="text-link" href="{{ $catalog['urls']['index'] }}">{{ __('catalog.brands') }}</a>
            @endif
            <h2>{{ $title }}</h2>
            @unless($catalog['standalone'])
                <p>{{ __('catalog.intro.'.$catalog['kind']) }}</p>
            @endunless
        </div>
    </div>
    <input type="hidden" id="catalog-csrf" value="{{ csrf_token() }}">
    <div id="admin-catalog" tabindex="-1" aria-label="{{ $title }}">
        <noscript>{{ __('catalog.javascript_required') }}</noscript>
    </div>
    <script type="application/json" id="admin-catalog-data">{!! \Illuminate\Support\Js::encode($catalog) !!}</script>
@endsection
