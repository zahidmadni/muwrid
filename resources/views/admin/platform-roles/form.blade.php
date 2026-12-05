@extends('layouts.admin')
@section('title', __($role->exists ? 'platform-access.edit_role' : 'dashboard.create_role'))

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-platform-roles.css') }}">
@endpush

@section('content')
<div class="platform-roles">
    <header class="page-heading">
        <div>
            <a href="{{ route('admin.platform-roles.index') }}" class="text-link">{{ __('dashboard.platform_roles') }}</a>
            <h2>{{ __($role->exists ? 'platform-access.edit_role' : 'dashboard.create_role') }}</h2>
        </div>
    </header>
    <form method="POST" action="{{ $role->exists ? route('admin.platform-roles.update', $role) : route('admin.platform-roles.store') }}" class="platform-roles-card platform-roles-form">
        @csrf
        <input type="hidden" name="_role_form" value="permissions">
        @if($role->exists) @method('PUT') @endif
        <div class="platform-roles-fields">
            <label>{{ __('dashboard.role_name') }} <input name="name" value="{{ old('name', $role->name) }}" maxlength="60" required></label>
            <label>{{ __('platform-access.description') }} <input name="description" value="{{ old('description', $role->description) }}" maxlength="255"></label>
        </div>
        @include('admin.platform-roles.permissions', ['selected' => old('_role_form') === 'permissions' ? collect(old('permissions', [])) : ($role->exists ? $role->permissions->pluck('name') : collect())])
        <div class="platform-roles-form-actions">
            <button class="btn btn-primary">{{ __($role->exists ? 'dashboard.save_changes' : 'dashboard.create_role') }}</button>
            <a class="btn btn-light" href="{{ route('admin.platform-roles.index') }}">{{ __('dashboard.cancel') }}</a>
        </div>
    </form>
    @if($role->exists)
        <form method="POST" action="{{ route('admin.platform-roles.assign', $role) }}" class="platform-roles-card platform-roles-form">
            @csrf
            @method('PUT')
            <h2>{{ __('dashboard.update_assignment') }}</h2>
            <div class="platform-roles-fields">
                <label>{{ __('dashboard.email_address') }} <input type="email" name="email" value="{{ old('email') }}" maxlength="255" required></label>
                <label>{{ __('dashboard.action') }}
                    <select name="assigned" required>
                        <option value="">{{ __('dashboard.select') }}</option>
                        <option value="1" @selected(old('assigned') === '1')>{{ __('dashboard.assign_role') }}</option>
                        <option value="0" @selected(old('assigned') === '0')>{{ __('dashboard.revoke_role') }}</option>
                    </select>
                </label>
            </div>
            <button class="btn btn-secondary">{{ __('dashboard.update_assignment') }}</button>
        </form>
    @endif
</div>
@endsection
