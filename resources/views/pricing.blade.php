@extends('layouts.public')
@section('title', __('Pricing').' '.__('· Mawrid'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pricing.css') }}?v={{ filemtime(public_path('css/pricing.css')) }}">
    @if(Vite::isRunningHot() || Vite::manifestHash())
        @vite('resources/js/pricing.js')
    @endif
@endpush

@section('content')
@php
    $arabic = app()->isLocale('ar');
    $valuesAr = config('pricing.values_ar');
@endphp
<main id="main" class="mawrid-packages">
    @include('pricing.plan-cards')

    @if($plans->isNotEmpty())
        @include('pricing.comparison')
    @endif

    @if($addOnGroups)
        @include('pricing.add-ons')
    @endif
</main>
@endsection
