@extends('layouts.admin')
@section('title', __($member->exists?'Edit user':'Add user'))
@section('content')
<div class="page-heading"><div><a href="{{ route('admin.users.index') }}" class="text-link">{{ __('← All users') }}</a><h1>{{ __($member->exists?'The right access, for the right person.':'Bring someone new on board.') }}</h1><p>{{ __($member->exists?'Update account details, password, and workspace access.':'Create an account in an existing company, or create a new company and its owner.') }}</p></div></div>
<form method="POST" action="{{ $member->exists?route('admin.users.update',$member):route('admin.users.store') }}" class="admin-form-grid">@csrf @if($member->exists) @method('PUT') @endif
 <section class="panel panel-body"><h3 class="admin-form-title">{{ __('Account information') }}</h3><div class="form-stack"><label>{{ __('Full name') }}<input name="name" value="{{ old('name',$member->name) }}" required maxlength="100" autocomplete="name"></label><label>{{ __('Email address') }}<input dir="ltr" name="email" type="email" value="{{ old('email',$member->email) }}" required maxlength="255" autocomplete="email"></label><div class="form-grid"><label>{{ __($member->exists?'New password':'Password') }}<input dir="ltr" type="password" name="password" minlength="8" autocomplete="new-password" @required(!$member->exists)></label><label>{{ __('Confirm password') }}<input dir="ltr" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" @required(!$member->exists)></label></div><p class="form-hint">{{ __('Use 8+ characters, uppercase, lowercase, and a number.') }} @if($member->exists) {{ __('Leave both password fields blank to keep the current password.') }} @endif</p>
 @if($member->exists)<input type="hidden" name="is_active" value="0"><label class="checkbox-label"><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$member->is_active))> {{ __('Account active') }}</label>@endif
 </div></section>
 <div class="admin-form-aside"><section class="panel panel-body"><h3 class="admin-form-title">{{ __('Workspace access') }}</h3><div class="form-stack">
 @if(!$member->exists)
 <label>{{ __('Existing company') }}<select name="company_id" data-company-select><option value="">{{ __('Select a company') }}</option>@foreach($companies as $company)<option value="{{ $company->id }}" @selected(old('company_id')==$company->id)>{{ $company->name }}</option>@endforeach</select></label>
 <label>{{ __('Or create a new company') }}<input name="new_company" value="{{ old('new_company') }}" placeholder="{{ __('New company name') }}" maxlength="150" data-new-company><small>{{ __('A new company starts a 14-day trial. This user becomes its Owner.') }}</small></label>
 @else
 <div class="admin-detail-field"><span>{{ __('Company') }}</span><strong>{{ $member->company?->name ?? __('Platform account') }}</strong></div>
 @endif
 @if(!$member->exists || $member->company_id)
 @php($selectedRole=old('role',$member->exists?$member->assignedRoles->firstWhere('company_id',$member->company_id)?->id:null))
 <label>{{ __('Workspace role') }}<select name="role" data-role-select data-fixed-company="{{ $member->company_id }}"><option value="">{{ __('Select a role') }}</option>@foreach($workspaceRoles as $role)<option value="{{ $role->id }}" data-company="{{ $role->company_id }}" @selected($selectedRole==$role->id) @if($member->exists && $member->company_id!==$role->company_id) disabled hidden @endif>{{ \App\Support\UiText::role($role->name) }}@if(!$member->exists) · {{ $companies->firstWhere('id',$role->company_id)?->name }} @endif</option>@endforeach</select></label>
 @endif
 @if($member->exists && $member->isPlatformAdmin())<div class="admin-protected-note"><x-icon name="shield" size="18"/><span>{{ __('Platform Admin access is protected. Workspace role changes do not remove it.') }}</span></div>@endif
 <button class="btn btn-primary btn-block">{{ __($member->exists?'Save user':'Create user') }} <x-icon name="check" size="17"/></button><a href="{{ route('admin.users.index') }}" class="btn btn-light btn-block">{{ __('Cancel') }}</a></div></section>
 @if($member->exists && !$member->isPlatformAdmin() && !$member->assignedRoles->contains('name','Owner'))
 <section class="panel panel-body admin-danger-zone"><h3>{{ __('Remove account') }}</h3><p>{{ __('Users with purchasing history must be deactivated to retain their records.') }}</p><button type="submit" form="delete-user-form" class="btn btn-danger btn-small">{{ __('Delete user') }}</button></section>
 @endif
 </div>
</form>
@if($member->exists && !$member->isPlatformAdmin() && !$member->assignedRoles->contains('name','Owner'))
<form id="delete-user-form" method="POST" action="{{ route('admin.users.destroy',$member) }}" data-confirm="{{ __('Delete this user account? This cannot be undone.') }}">@csrf @method('DELETE')</form>
@endif
@endsection
