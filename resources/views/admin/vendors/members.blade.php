<section class="vendor-editor-card" aria-labelledby="vendor-members-heading">
    <h2 id="vendor-members-heading"><span><x-icon name="users" size="18"/></span>{{ __('vendors.users') }}</h2>
    <ul class="vendor-editor-members">
        <li>
            <strong>{{ $vendor->account->name }}</strong>
            <bdi>{{ $vendor->account->email }}</bdi>
            <span>{{ __('vendors.role_admin') }} · {{ __('vendors.primary_account') }}</span>
        </li>
        @foreach($vendor->members as $member)
            <li>
                <details @if($errors->getBag('vendor-member-'.$member->id)->any()) open @endif>
                    <summary><strong>{{ $member->account->name }}</strong> · {{ __('vendors.role_'.$member->role) }}</summary>
                    @include('admin.vendors.member-form')
                </details>
            </li>
        @endforeach
    </ul>
    <details @if($errors->getBag('vendor-member-new')->any()) open @endif>
        <summary>{{ __('vendors.add_user') }}</summary>
        @include('admin.vendors.member-form', ['member' => null])
    </details>
</section>
