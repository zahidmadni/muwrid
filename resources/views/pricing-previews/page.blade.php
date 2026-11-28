@extends('layouts.public')
@section('title', __('Pricing').' · '.__('pricing_preview.'.$concept).' · Mawrid')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pricing-previews.css') }}?v={{ filemtime(public_path('css/pricing-previews.css')) }}">
@endpush

@section('content')
@php
    $billing = $yearly ? ['billing' => 'yearly'] : [];
    $explorerSelection = $concept === 'explorer' ? ['goal' => $goal, 'plan' => $plan] : [];
    $previewUrl = fn (string $target, array $query = []) => route('pricing.preview', ['concept' => $target] + array_replace($billing, $query));
@endphp
<main id="main" class="lp-preview lp-{{ $concept }}">
    <div class="lp-review">
        <nav class="mawrid-shell lp-shell" aria-label="{{ __('pricing_preview.navigation') }}">
            <strong>{{ __('pricing_preview.navigation') }}</strong>
            @foreach(['premium', 'comparison', 'explorer'] as $target)
                <a href="{{ $previewUrl($target) }}" @if($concept === $target) aria-current="page" @endif>{{ __('pricing_preview.'.$target) }}</a>
            @endforeach
        </nav>
    </div>
    @include('pricing-previews.'.$concept)
    @include('pricing-previews.support')
</main>
@endsection
