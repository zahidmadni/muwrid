@extends('layouts.admin')
@section('title', __('dashboard.settings'))

@section('content')
<div class="page-heading"><h2>{{ __('dashboard.settings') }}</h2></div>
<div class="admin-form-grid">
    <section class="panel panel-body">
        <h2 class="admin-form-title">{{ __('dashboard.account_information') }}</h2>
        <x-avatar-upload :upload-url="route('admin.account-settings.avatar')" :remove-url="route('admin.account-settings.avatar.remove')"/>
        <form method="POST" action="{{ route('admin.account-settings.update') }}" class="form-stack">
            @csrf
            @method('PATCH')
            <label>{{ __('dashboard.full_name') }}
                <input name="name" value="{{ old('name', auth()->user()->name) }}" required maxlength="100" autocomplete="name">
            </label>
            <label>{{ __('dashboard.email_address') }}
                <input dir="ltr" type="email" value="{{ auth()->user()->email }}" readonly>
            </label>
            <div><button class="btn btn-primary">{{ __('dashboard.save_changes') }}</button></div>
        </form>
    </section>
    <section class="panel panel-body">
        <h2 class="admin-form-title">{{ __('dashboard.password_security') }}</h2>
        <form method="POST" action="{{ route('admin.account-settings.password') }}" class="form-stack">
            @csrf
            @method('PUT')
            @foreach([
                'current_password' => __('dashboard.current_password'),
                'password' => __('dashboard.new_password'),
                'password_confirmation' => __('dashboard.confirm_new_password'),
            ] as $field => $label)
                <div class="form-stack">
                    <label for="account-{{ $field }}">{{ $label }}</label>
                    <div class="admin-password-field">
                        <input id="account-{{ $field }}" dir="ltr" type="password" name="{{ $field }}" required
                            autocomplete="{{ $field === 'current_password' ? 'current-password' : 'new-password' }}">
                        <button type="button" class="admin-password-reveal" data-password-toggle aria-controls="account-{{ $field }}"
                            data-show-label="{{ __('site.show_password') }}" data-hide-label="{{ __('site.hide_password') }}" aria-label="{{ __('site.show_password') }}">
                            <x-icon name="eye" size="19"/>
                        </button>
                    </div>
                </div>
            @endforeach
            <div><button class="btn btn-primary">{{ __('dashboard.update_password') }}</button></div>
        </form>
    </section>
</div>
@endsection
