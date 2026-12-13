{{-- Every 403 (including "Your account has no workspace.") keeps a way out: a working sign-out. --}}
@php($signedInUser = rescue(fn () => auth()->user(), null, false))
@php($message = isset($exception) && $exception->getMessage() !== '' && $exception->getMessage() !== 'This action is unauthorized.' ? $exception->getMessage() : null)
@extends('errors.layout', ['code' => 403])

@section('title', __('errors.forbidden_title'))
@section('message', __('errors.forbidden_hint'))
@section('icon')
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14.5v2.5"/></svg>
@endsection

@section('details')
    @if($message)
        <p class="error-note"><strong>{{ $message }}</strong></p>
    @endif
    @if($signedInUser)
        <p class="error-account">{{ __('errors.signed_in_as', ['name' => $signedInUser->name]) }} · <bdi>{{ $signedInUser->email }}</bdi></p>
    @endif
@endsection

@if($signedInUser)
    @section('actions')
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-primary error-btn">
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l5-5-5-5M15 12H3"/></svg>
                {{ __('errors.sign_out') }}
            </button>
        </form>
        <a class="btn btn-light error-btn" href="{{ route('home') }}">{{ __('errors.go_home') }}</a>
        <a class="btn btn-light error-btn" href="{{ route('dashboard') }}">{{ __('errors.dashboard') }}</a>
    @endsection
@endif
