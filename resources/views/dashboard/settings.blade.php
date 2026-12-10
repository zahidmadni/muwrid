@extends('layouts.app')
@section('title', __('dashboard.settings'))

@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow">{{ __('dashboard.make_yourself_at_home') }}</span>
        <h2>{{ __('dashboard.a_workspace_that_feels_like_yours') }}<span class="green">.</span></h2>
        <p>{{ __('dashboard.keep_your_profile_business_details_and_account_security_up_to_date') }}</p>
    </div>
</div>

<div class="settings-grid">
    <div class="settings-description">
        <span class="stat-icon mint"><x-icon name="users"/></span>
        <h3>{{ __('dashboard.profile_workspace') }}</h3>
        <p>{{ __('dashboard.the_details_that_help_your_team_work_better_together') }}</p>
    </div>
    <section class="panel panel-body">
        <div class="settings-avatar">
            <span class="avatar avatar-large">{{ auth()->user()->initials() }}</span>
            <div>
                <h3>{{ auth()->user()->name }}</h3>
                <p>{{ \App\Support\UiText::role(auth()->user()->getRoleNames()->first()) }}@if(auth()->user()->company) · {{ auth()->user()->company->name }}@endif</p>
            </div>
        </div>
        <form method="POST" action="{{ route('settings.update') }}" class="form-stack">
            @csrf
            @method('PATCH')
            <div class="form-grid">
                <label>{{ __('dashboard.full_name') }}<input name="name" value="{{ old('name', auth()->user()->name) }}" required maxlength="100" autocomplete="name"></label>
                @if(auth()->user()->company)
                    <label>{{ __('dashboard.email_address') }}<input dir="ltr" type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required autocomplete="email"></label>
                @endif
            </div>
            @if(auth()->user()->company)
                <label>{{ __('dashboard.company_name') }}<input name="company" value="{{ old('company', auth()->user()->company->name) }}" required maxlength="150" @readonly(!auth()->user()->can('manage settings'))></label>
            @endif
            <div><button class="btn btn-primary">{{ __('dashboard.save_changes') }} <x-icon name="check" size="17"/></button></div>
        </form>
    </section>

    <div class="settings-description">
        <span class="stat-icon blue"><x-icon name="lock"/></span>
        <h3>{{ __('dashboard.password_security') }}</h3>
        <p>{{ __('dashboard.a_strong_password_is_a_small_step_that_makes_a_big_difference') }}</p>
    </div>
    <section class="panel panel-body">
        <form method="POST" action="{{ route('settings.password') }}" class="form-stack">
            @csrf
            @method('PUT')
            <label>{{ __('dashboard.current_password') }}<input dir="ltr" type="password" name="current_password" required autocomplete="current-password"></label>
            <div class="form-grid">
                <label>{{ __('dashboard.new_password') }}<input dir="ltr" type="password" name="password" required minlength="8" autocomplete="new-password"></label>
                <label>{{ __('dashboard.confirm_new_password') }}<input dir="ltr" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
            </div>
            <p class="form-hint">{{ __('dashboard.use_at_least_8_characters_with_uppercase_lowercase_and_a_number') }}</p>
            <div><button class="btn btn-primary">{{ __('dashboard.update_password') }} <x-icon name="lock" size="16"/></button></div>
        </form>
    </section>
</div>
@endsection
