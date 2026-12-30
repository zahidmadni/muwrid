@extends('layouts.app')
@section('title', __('payments.invoices'))
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/subscription.css') }}?v={{ filemtime(public_path('css/subscription.css')) }}">
@endpush
@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow">{{ __('payments.billing') }}</span>
        <h2>{{ __('payments.invoices') }}<span class="green">.</span></h2>
        <p>{{ __('payments.invoices_page_text') }}</p>
    </div>
</div>
<section class="panel">
    <div class="panel-body wallet-entries">
        @include('dashboard.invoice-list', ['url' => fn ($invoice) => route('subscription.invoice', ['invoice' => $invoice->id])])
        {{ $invoices->links() }}
    </div>
</section>
@endsection
