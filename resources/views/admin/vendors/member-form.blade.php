@php
    $memberAccount = $member?->account;
    $memberErrors = $errors->getBag('vendor-member-'.($member?->id ?? 'new'));
    $memberField = fn ($key, $default) => $memberErrors->any() ? old($key, $default) : $default;
@endphp
<form class="vendor-editor-member-form" method="POST" action="{{ $member ? route('admin.vendors.members.update', [$vendor, $member]) : route('admin.vendors.members.store', $vendor) }}">
    @csrf
    @if($member) @method('PUT') @endif
    @if($memberErrors->any())
        <ul class="text-danger" role="alert">
            @foreach($memberErrors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    @endif
    <div class="vendor-editor-fields">
        <label>{{ __('dashboard.name') }}
            <input name="member_name" value="{{ $memberField('member_name', $memberAccount?->name) }}" maxlength="100" required>
        </label>
        <label>{{ __('vendors.email') }}
            <input name="member_email" type="email" dir="ltr" value="{{ $memberField('member_email', $memberAccount?->email) }}" maxlength="255" required>
        </label>
        <label>{{ __('vendors.user_role') }}
            <select name="member_role">
                @foreach(\App\Models\VendorUser::ROLES as $role)
                    <option value="{{ $role }}" @selected($memberField('member_role', $member?->role ?? 'staff') === $role)>{{ __('vendors.role_'.$role) }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('vendors.access_status') }}
            <select name="member_active">
                <option value="1" @selected($memberField('member_active', $memberAccount?->is_active ?? true))>{{ __('vendors.enabled') }}</option>
                <option value="0" @selected(!$memberField('member_active', $memberAccount?->is_active ?? true))>{{ __('vendors.disabled') }}</option>
            </select>
        </label>
        <label>{{ __($member ? 'vendors.new_password' : 'vendors.password') }}
            <input name="password" type="password" autocomplete="new-password" dir="ltr" @required(!$member)>
        </label>
        <label>{{ __('vendors.confirm_password') }}
            <input name="password_confirmation" type="password" autocomplete="new-password" dir="ltr" @required(!$member)>
        </label>
    </div>
    <button type="submit" class="btn btn-primary">{{ __('vendors.save_user') }}</button>
</form>
