@extends('layouts.admin')
@section('title', __('platform-access.add_staff'))

@section('content')
<div class="page-heading">
    <div>
        <a href="{{ route('admin.users.index') }}" class="text-link">{{ __('admin-modules.pages.employees') }}</a>
        <h2>{{ __('platform-access.add_staff') }}</h2>
        <p>{{ __('platform-access.add_staff_description') }}</p>
    </div>
</div>
<form method="POST" action="{{ route('admin.users.store-staff') }}" class="admin-form-grid">@csrf
 <section class="panel panel-body"><h3 class="admin-form-title">{{ __('dashboard.account_information') }}</h3><div class="form-stack">
 <label>{{ __('dashboard.full_name') }}<input name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name"></label>
 @error('name')<small class="text-danger">{{ $message }}</small>@enderror
 <label>{{ __('dashboard.email_address') }}<input dir="ltr" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email"></label>
 @error('email')<small class="text-danger">{{ $message }}</small>@enderror
 <label>{{ __('buyers.mobile') }}<input name="mobile" type="tel" dir="ltr" value="{{ old('mobile') }}" maxlength="32" autocomplete="tel"></label>
 <label>{{ __('buyers.address') }}<textarea name="address" rows="2" maxlength="2000" autocomplete="street-address">{{ old('address') }}</textarea></label>
 <div class="form-grid">
 @foreach(['password' => __('Password'), 'password_confirmation' => __('dashboard.confirm_password')] as $field => $label)
    <div class="form-stack">
        <label for="staff-{{ $field }}">{{ $label }}</label>
        <div class="admin-password-field">
            <input id="staff-{{ $field }}" dir="ltr" type="password" name="{{ $field }}" minlength="8" autocomplete="new-password" required>
            <button type="button" class="admin-password-reveal" data-password-toggle aria-controls="staff-{{ $field }}"
                data-show-label="{{ __('site.show_password') }}" data-hide-label="{{ __('site.hide_password') }}" aria-label="{{ __('site.show_password') }}">
                <x-icon name="eye" size="19"/>
            </button>
        </div>
    </div>
 @endforeach
 </div><p class="form-hint">{{ __('dashboard.use_8_characters_uppercase_lowercase_and_a_number') }}</p>
 @error('password')<small class="text-danger">{{ $message }}</small>@enderror
 </div></section>
 <div class="admin-form-aside"><section class="panel panel-body"><h3 class="admin-form-title">{{ __('dashboard.platform_roles') }}</h3><div class="form-stack">
 @if($roles->isEmpty())
    <p>{{ __('platform-access.no_staff_roles') }} <a class="text-link" href="{{ route('admin.platform-roles.create') }}">{{ __('dashboard.manage_permissions') }}</a></p>
 @else
    <label>{{ __('platform-access.staff_role') }}<select name="role" required><option value="">{{ __('dashboard.select_a_role') }}</option>@foreach($roles as $role)<option value="{{ $role->id }}" @selected(old('role')==$role->id)>{{ \App\Support\UiText::role($role->name) }}</option>@endforeach</select></label>
    <small class="form-hint">{{ __('platform-access.staff_role_hint') }}</small>
    @error('role')<small class="text-danger">{{ $message }}</small>@enderror
 @endif
 <button class="btn btn-primary btn-block" @disabled($roles->isEmpty())>{{ __('platform-access.add_staff') }} <x-icon name="check" size="17"/></button>
 <a href="{{ route('admin.users.index') }}" class="btn btn-light btn-block">{{ __('dashboard.cancel') }}</a>
 </div></section></div>
</form>
@endsection
