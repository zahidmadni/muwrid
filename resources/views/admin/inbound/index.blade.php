@extends('layouts.admin')
@section('title', __('dashboard.'.$section))
@section('content')
<div class="page-heading">
    <h2>{{ __('dashboard.'.$section) }}</h2>
</div>
<section class="panel">
    <div class="empty-state">
        <p>{{ __('dashboard.inbound_empty') }}</p>
    </div>
</section>
@endsection
