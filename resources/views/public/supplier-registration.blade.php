@extends('layouts.public')
@section('title', __('site.register_as_supplier').' | '.__('site.mawrid'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/supplier-registration.css') }}?v={{ filemtime(public_path('css/supplier-registration.css')) }}">
@endpush

@section('content')
<main id="main" class="supplier-registration">
    <div class="mawrid-shell supplier-registration-layout">
        <section class="supplier-registration-intro" aria-labelledby="supplier-heading">
            <div class="supplier-registration-copy">
                <span class="supplier-registration-icon"><x-icon name="building" size="24"/></span>
                <h1 id="supplier-heading">{{ __('supplier-requests.hero') }}</h1>
                <p>{{ __('supplier-requests.intro') }}</p>
            </div>
            <img class="supplier-registration-photo" src="{{ asset('images/mawrid-warehouse.jpg') }}" alt="" fetchpriority="high">
            <div class="supplier-registration-next">
                <h2>{{ __('supplier-requests.next') }}</h2>
                <ul>
                    <li><x-icon name="check" size="18"/><span>{{ __('supplier-requests.review') }}</span></li>
                    <li><x-icon name="mail" size="18"/><span>{{ __('supplier-requests.contact') }}</span></li>
                </ul>
            </div>
        </section>

        <section class="supplier-registration-card" aria-labelledby="supplier-application-heading">
            <h2 id="supplier-application-heading">{{ __('supplier-requests.application') }}</h2>
            <p class="supplier-registration-description">{{ __('supplier-requests.description') }}</p>
            @if(session('success'))
                <div class="supplier-registration-success" role="status"><x-icon name="check" size="19"/>{{ __('supplier-requests.success') }}</div>
            @endif
            @include('home.inquiry-form', ['inquiry' => 'supplier', 'isActive' => true, 'supplierApplication' => true])
        </section>
    </div>
</main>
@endsection
