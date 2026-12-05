@extends('layouts.admin')
@section('title', __('buyers.subscription_history'))

@section('content')
<div class="page-heading">
    <div>
        <h2>{{ __('buyers.subscription_history') }}</h2>
        <p><bdi>{{ $company->name }}</bdi></p>
    </div>
    <a class="btn btn-light" href="{{ $backUrl }}">{{ __('subscriptions.history_back') }}</a>
</div>
<div class="panel panel-body">
    @include('admin.subscriptions.history', ['showHistoryHeading' => false])
    {{ $subscriptionHistory->links() }}
</div>
@endsection
