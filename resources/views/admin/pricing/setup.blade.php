@extends('layouts.admin')
@section('title', __('dashboard.public_pricing'))
@section('content')
<div class="page-heading"><div><h2>{{ __('dashboard.public_pricing') }}</h2></div></div>
<section class="panel panel-body">
    <p>{{ __('dashboard.run_the_pricing_database_migration_to_enable_editing') }}</p>
</section>
@endsection
