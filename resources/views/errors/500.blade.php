@extends('errors.layout', ['code' => 500])

@section('title', __('errors.server_title'))
@section('message', __('errors.server_hint'))
@section('icon')
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2.5 20h19L12 3Z"/><path d="M12 10v4M12 17h.01"/></svg>
@endsection
