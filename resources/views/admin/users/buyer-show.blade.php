@extends('layouts.admin')
@section('title', __('buyers.summary'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-buyer.css') }}?v={{ filemtime(public_path('css/admin-buyer.css')) }}">
    @if($justCreated)
        <link rel="stylesheet" href="{{ asset('css/admin-customer-form.css') }}?v={{ filemtime(public_path('css/admin-customer-form.css')) }}">
    @endif
@endpush

@push('scripts')
    @vite('resources/js/buyer-360.js')
    @if($canManage)
        <script src="{{ asset('js/admin-customer-manage.js') }}?v={{ filemtime(public_path('js/admin-customer-manage.js')) }}" defer></script>
    @endif
@endpush

@section('content')
<div class="buyer-360">
    <div class="buyer-360-breadcrumb">
        <span>{{ __('buyers.summary') }}</span>
        <button type="button" class="btn btn-light btn-small buyer-activity-button" data-dialog-open="customer-activity" aria-haspopup="dialog"><x-icon name="clock" size="16"/> {{ __('buyer-activity.button') }}</button>
    </div>
    @includeWhen($justCreated, 'admin.users.customer-credentials')
    @include('admin.users.buyer-summary')
    @include('admin.users.customer-activity')
    @includeWhen($canManage, 'admin.users.customer-manage')
    <x-success-toast template />
</div>
@endsection
