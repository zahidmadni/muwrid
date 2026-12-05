@extends('layouts.admin')
@section('title', __('admin-modules.pages.'.$page))
@section('content')
<div class="page-heading">
    <div>
        <div class="eyebrow">{{ __('admin-modules.sections.'.$section) }}</div>
        <h2>{{ __('admin-modules.pages.'.$page) }}</h2>
    </div>
</div>
<section class="panel">
    <div class="empty-state"><p>{{ __('admin-modules.unavailable') }}</p></div>
</section>
@endsection
