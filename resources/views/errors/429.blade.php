@extends('errors.layout', ['code' => 429])

@section('title', __('errors.too_many_title'))
@section('message', __('errors.too_many_hint'))
@section('icon')
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a9 9 0 1 0 9 9"/><path d="M12 7v5l3 2M17 3h4v4"/></svg>
@endsection
