@extends('layouts.admin')
@section('title', __('dashboard.help_support'))
@section('content')
<div class="page-heading"><div><h2>{{ __('dashboard.help_support') }}</h2></div></div>
<section class="panel panel-body">
    <p>{{ __('dashboard.run_the_help_database_migration_to_enable_editing') }}</p>
</section>
@endsection
