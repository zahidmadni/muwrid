@extends('layouts.admin')
@section('title', $config['labels']['title'])

@push('scripts')
    @vite('resources/js/admin-buyers.js')
@endpush

@section('content')
<div id="admin-buyer-directory" aria-busy="true"><p class="panel-body">{{ $config['labels']['loading'] }}</p></div>
<script id="admin-buyer-directory-config" type="application/json">{!! \Illuminate\Support\Js::encode($config) !!}</script>
@endsection
