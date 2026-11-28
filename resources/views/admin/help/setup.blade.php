@extends('layouts.admin')
@section('title', __('Help & Support'))
@section('content')
<div class="page-heading"><div><h1>{{ __('Help & Support') }}</h1></div></div>
<section class="panel panel-body">
    <p>{{ __('Run the Help database migration to enable editing.') }}</p>
</section>
@endsection
