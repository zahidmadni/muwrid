@extends('layouts.admin')
@section('title', __('Public pricing'))
@section('content')
<div class="page-heading"><div><h1>{{ __('Public pricing') }}</h1></div></div>
<section class="panel panel-body">
    <p>{{ __('Run the pricing database migration to enable editing.') }}</p>
</section>
@endsection
