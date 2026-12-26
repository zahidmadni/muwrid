@extends('layouts.admin')
@section('title', __('platform-access.edit_staff'))

@section('content')
<div class="page-heading">
    <div>
        <a href="{{ route('admin.users.index') }}" class="text-link">{{ __('platform-access.staff') }}</a>
        <h2>{{ __('platform-access.edit_staff') }}</h2>
        <p>{{ __('platform-access.edit_staff_description') }}</p>
    </div>
</div>
<form method="POST" action="{{ route('admin.users.update', $member) }}" class="admin-form-grid">@csrf @method('PUT')
 <section class="panel panel-body"><h3 class="admin-form-title">{{ __('dashboard.account_information') }}</h3><div class="form-stack"><label>{{ __('dashboard.full_name') }}<input name="name" value="{{ old('name',$member->name) }}" required maxlength="100" autocomplete="name"></label><label>{{ __('dashboard.email_address') }}<input dir="ltr" name="email" type="email" value="{{ old('email',$member->email) }}" required maxlength="255" autocomplete="email"></label><label>{{ __('buyers.mobile') }}<input name="mobile" type="tel" dir="ltr" value="{{ old('mobile',$member->mobile) }}" maxlength="32" autocomplete="tel"></label><label>{{ __('buyers.address') }}<textarea name="address" rows="2" maxlength="2000" autocomplete="street-address">{{ old('address',$member->address) }}</textarea></label>
 <div class="form-grid">
 @foreach(['password' => __('New password'), 'password_confirmation' => __('dashboard.confirm_password')] as $field => $label)
    <div class="form-stack">
        <label for="user-{{ $field }}">{{ $label }}</label>
        <div class="admin-password-field">
            <input id="user-{{ $field }}" dir="ltr" type="password" name="{{ $field }}" minlength="8" autocomplete="new-password">
            <button type="button" class="admin-password-reveal" data-password-toggle aria-controls="user-{{ $field }}"
                data-show-label="{{ __('site.show_password') }}" data-hide-label="{{ __('site.hide_password') }}" aria-label="{{ __('site.show_password') }}">
                <x-icon name="eye" size="19"/>
            </button>
        </div>
    </div>
 @endforeach
 </div><p class="form-hint">{{ __('dashboard.use_8_characters_uppercase_lowercase_and_a_number') }} {{ __('dashboard.leave_both_password_fields_blank_to_keep_the_current_password') }}</p>
 <input type="hidden" name="is_active" value="0"><label class="checkbox-label"><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$member->is_active))> {{ __('dashboard.account_active') }}</label>
 </div></section>
 <div class="admin-form-aside"><section class="panel panel-body"><h3 class="admin-form-title">{{ __('dashboard.workspace_access_9973694') }}</h3><div class="form-stack">
 <div class="admin-detail-field"><span>{{ __('dashboard.company_7a19949') }}</span><strong>{{ $member->company?->name ?? __('dashboard.platform_account') }}</strong></div>
 @if($member->company_id)
 @php($selectedRole=old('role',$member->assignedRoles->firstWhere('company_id',$member->company_id)?->id))
 <label>{{ __('dashboard.workspace_role') }}<select name="role" data-role-select data-fixed-company="{{ $member->company_id }}"><option value="">{{ __('dashboard.select_a_role') }}</option>@foreach($workspaceRoles as $role)<option value="{{ $role->id }}" data-company="{{ $role->company_id }}" @selected($selectedRole==$role->id) @if($member->company_id!==$role->company_id) disabled hidden @endif>{{ \App\Support\UiText::role($role->name) }}</option>@endforeach</select></label>
 @endif
 @if($member->isPlatformAdmin())<div class="admin-protected-note"><x-icon name="shield" size="18"/><span>{{ __('dashboard.platform_admin_access_is_protected_workspace_role_changes_do_not_remove_it') }}</span></div>@endif
 <button class="btn btn-primary btn-block">{{ __('Save user') }} <x-icon name="check" size="17"/></button><a href="{{ route('admin.users.index') }}" class="btn btn-light btn-block">{{ __('dashboard.cancel') }}</a></div></section>
 @if(!$member->isPlatformAdmin() && !$member->assignedRoles->contains('name','Owner'))
 <section class="panel panel-body admin-danger-zone"><h3>{{ __('dashboard.remove_account') }}</h3><p>{{ __('dashboard.users_with_purchasing_history_must_be_deactivated_to_retain_their_records') }}</p><button type="submit" form="delete-user-form" class="btn btn-danger btn-small">{{ __('dashboard.delete_user') }}</button></section>
 @endif
 </div>
</form>
@if($canReceivePlatformRole)
    <section class="panel panel-body">
        <h2 class="admin-form-title">{{ __('dashboard.platform_roles') }}</h2>
        <p>{{ $member->platformRoles->pluck('name')->implode(', ') ?: __('platform-access.no_assigned_roles') }}</p>
        @can('permissions.manage')
            <div class="form-stack">
                @foreach($platformRoles as $role)
                    @php($assigned = $member->platformRoles->contains('id', $role->id))
                    <form method="POST" action="{{ route('admin.platform-roles.assign', $role) }}" class="form-grid">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="email" value="{{ $member->email }}">
                        <input type="hidden" name="assigned" value="{{ $assigned ? '0' : '1' }}">
                        <input type="hidden" name="return_to_user" value="1">
                        <strong>{{ $role->name }}</strong>
                        <button class="btn btn-secondary" @disabled(!$assigned && !$member->is_active)>
                            {{ $assigned ? __('dashboard.revoke_role') : __('dashboard.assign_role') }}
                        </button>
                    </form>
                @endforeach
                <a class="text-link" href="{{ route('admin.platform-roles.index') }}">{{ __('dashboard.manage_permissions') }}</a>
            </div>
        @endcan
    </section>
@endif

@if(!$member->isPlatformAdmin() && !$member->assignedRoles->contains('name','Owner'))
<form id="delete-user-form" method="POST" action="{{ route('admin.users.destroy',$member) }}" data-confirm="{{ __('dashboard.delete_this_user_account_this_cannot_be_undone') }}">@csrf @method('DELETE')</form>
@endif
@endsection
