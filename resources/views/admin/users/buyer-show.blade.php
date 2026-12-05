@extends('layouts.admin')
@section('title', __('buyers.summary'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-buyer.css') }}?v={{ filemtime(public_path('css/admin-buyer.css')) }}">
@endpush

@push('scripts')
    @vite('resources/js/buyer-360.js')
@endpush

@section('content')
<div class="buyer-360">
    <div class="buyer-360-breadcrumb">
        <span>{{ __('buyers.summary') }}</span>
    </div>
    @include('admin.users.buyer-summary')
</div>
@endsection
