@extends('layouts.admin')
@section('title', __($buyers ? 'platform-access.buyers' : 'admin-modules.pages.employees'))

@section('content')
<div class="page-heading">
    <div>
        <h2>{{ __($buyers ? 'platform-access.buyers' : 'admin-modules.pages.employees') }}</h2>
        <p>{{ __($buyers ? 'platform-access.buyers_description' : 'platform-access.staff_description') }}</p>
    </div>
    @if($buyers)
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><x-icon name="plus" size="17"/> {{ __('platform-access.add_buyer') }}</a>
    @elseif(auth()->user()->can('permissions.manage'))
        <div style="display:flex;flex-wrap:wrap;gap:8px">
            <a href="{{ route('admin.platform-roles.index') }}" class="btn btn-secondary">{{ __('dashboard.platform_roles') }}</a>
            <a href="{{ route('admin.users.create-staff') }}" class="btn btn-primary"><x-icon name="plus" size="17"/> {{ __('platform-access.add_staff') }}</a>
        </div>
    @endif
</div>
<form method="GET" class="market-filters admin-filters">
    <div class="search-field">
        <x-icon name="search" size="18"/>
        <input name="q" type="search" value="{{ request('q') }}" placeholder="{{ __('dashboard.search_name_or_email') }}" aria-label="{{ __('dashboard.search_users') }}">
    </div>
    @if($buyers && request()->filled('company_id'))
        <input type="hidden" name="company_id" value="{{ request()->integer('company_id') }}">
    @endif
    <select name="active" aria-label="{{ __('dashboard.account_status') }}">
        <option value="">{{ __('dashboard.all_statuses') }}</option>
        <option value="1" @selected(request('active') === '1')>{{ __('dashboard.active') }}</option>
        <option value="0" @selected(request('active') === '0')>{{ __('dashboard.inactive') }}</option>
    </select>
    <button class="btn btn-primary">{{ __('dashboard.filter') }}</button>
</form>
<section class="panel">
    <div class="panel-heading"><h3>{{ __($buyers ? 'platform-access.buyers' : 'admin-modules.pages.employees') }} <span class="count-label">{{ $users->total() }}</span></h3></div>
    <div class="table-wrap">
        <table>
            <thead><tr>
                <th>{{ __('dashboard.user') }}</th>
                @if($buyers)<th>{{ __('dashboard.company_7a19949') }}</th>@endif
                <th>{{ __($buyers ? 'dashboard.workspace_role' : 'dashboard.platform_roles') }}</th>
                <th>{{ __('dashboard.status') }}</th>
                <th>{{ __('dashboard.joined') }}</th>
                <th>{{ __('dashboard.actions') }}</th>
            </tr></thead>
            <tbody>
            @forelse($users as $member)
                <tr>
                    <td>
                        <a href="{{ route($buyers ? 'admin.buyers.show' : 'admin.users.edit', $member) }}" class="table-person admin-user-cell">
                            <span class="avatar"><x-user-avatar :user="$member"/></span>
                            <span><strong>{{ $member->name }}</strong><small>{{ $member->email }}</small></span>
                        </a>
                    </td>
                    @if($buyers)<td>{{ $member->company?->name }}</td>@endif
                    <td><div class="admin-role-badges">
                        @if($buyers)
                            @foreach($member->assignedRoles->where('company_id', $member->company_id) as $role)
                                <span class="pill neutral">{{ \App\Support\UiText::role($role->name) }}</span>
                            @endforeach
                        @else
                            @foreach($member->platformRoles as $role)
                                <span class="pill admin-pill">{{ $role->name === \App\Services\PlatformAccess::ROLE ? __('dashboard.platform_admin') : $role->name }}</span>
                            @endforeach
                        @endif
                    </div></td>
                    <td><span class="pill {{ $member->is_active ? 'approved' : 'rejected' }}">{{ __($member->is_active ? 'Active' : 'Inactive') }}</span></td>
                    <td>{{ $member->created_at->translatedFormat('d M Y') }}</td>
                    <td><a href="{{ route($buyers ? 'admin.buyers.show' : 'admin.users.edit', $member) }}" class="btn btn-light btn-small">{{ __($buyers ? 'buyers.view_summary' : 'dashboard.manage_bf58d17') }}</a></td>
                </tr>
            @empty
                <tr><td colspan="{{ $buyers ? 6 : 5 }}"><div class="empty-state"><x-icon name="users" size="30"/><h3>{{ __('dashboard.no_matching_users') }}</h3></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
{{ $users->links() }}
@endsection
