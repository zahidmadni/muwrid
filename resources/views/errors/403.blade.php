{{-- Every 403 (including "Your account has no workspace.") keeps a way out: a working sign-out. --}}
@php($user = auth()->user())
@php($message = isset($exception) && $exception->getMessage() !== '' && $exception->getMessage() !== 'This action is unauthorized.' ? $exception->getMessage() : null)
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('errors.forbidden_title') }}</title>
    <x-site-styles/>
</head>
<body class="landing-body">
    <main class="terms-content" style="display:grid;gap:14px;justify-items:start;max-width:560px">
        <h1>{{ __('errors.forbidden_title') }}</h1>
        @if($message)
            <p><strong>{{ $message }}</strong></p>
        @endif
        <p>{{ __('errors.forbidden_hint') }}</p>
        @if($user)
            <p>{{ __('errors.signed_in_as', ['name' => $user->name]) }} · <bdi>{{ $user->email }}</bdi></p>
            <div style="display:flex;flex-wrap:wrap;gap:10px">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">{{ __('errors.sign_out') }}</button>
                </form>
                <a class="btn btn-light" href="{{ route('home') }}">{{ __('Home') }}</a>
            </div>
        @else
            <a class="btn btn-primary" href="{{ route('home') }}">{{ __('Home') }}</a>
        @endif
    </main>
</body>
</html>
