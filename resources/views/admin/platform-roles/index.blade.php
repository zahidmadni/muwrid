@extends('layouts.admin')
@section('title', __('dashboard.platform_roles'))

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-platform-roles.css') }}">
@endpush

@section('content')
<div class="platform-roles">
    <header class="page-heading">
        <div>
            <h2>{{ __('dashboard.platform_roles') }}</h2>
            <p>{{ __('platform-access.intro') }}</p>
        </div>
    </header>
    <section class="platform-roles-card platform-roles-table">
        <div class="platform-roles-toolbar">
            <form method="GET" action="{{ route('admin.platform-roles.index') }}" class="platform-roles-search">
                <div class="search-field">
                    <x-icon name="search" size="18"/>
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('dashboard.search_roles') }}" aria-label="{{ __('dashboard.search_roles') }}">
                </div>
                <button class="btn btn-secondary">{{ __('dashboard.search') }}</button>
            </form>
            <a class="btn btn-primary" href="{{ route('admin.platform-roles.create') }}"><x-icon name="plus" size="17"/> {{ __('dashboard.create_role') }}</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr>
                    <th scope="col">{{ __('dashboard.role_name') }}</th>
                    <th scope="col">{{ __('platform-access.description') }}</th>
                    <th scope="col">{{ __('platform-access.assigned_users') }}</th>
                    <th scope="col">{{ __('dashboard.actions') }}</th>
                </tr></thead>
                <tbody>
                    @forelse($roles as $role)
                        <tr>
                            <td><strong>{{ \App\Support\UiText::role($role->name) }}</strong></td>
                            <td>{{ $role->description ?: '—' }}</td>
                            <td>{{ $role->users_count }}</td>
                            <td>
                                @can('manage-platform-role', $role)
                                    <a class="btn btn-light btn-small" href="{{ route('admin.platform-roles.edit', $role) }}">{{ __('dashboard.edit') }}</a>
                                @else
                                    <span class="pill neutral">{{ __('platform-access.protected') }}</span>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">{{ __('platform-access.no_roles') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $roles->links() }}
    </section>
        <aside class="platform-roles-card platform-roles-activity">
            <h2>{{ __('dashboard.recent_role_changes') }}</h2>
            <ul>
                @forelse($activity as $entry)
                    <li>
                        <strong>{{ __('platform-access.activity.'.$entry->action) }}</strong>
                        <span>{{ $entry->description }}@isset($entry->changes['user_id']) · {{ __('dashboard.user_id_id', ['id' => $entry->changes['user_id']]) }}@endisset</span>
                        <small>{{ $entry->actor?->name ?? __('dashboard.command_line') }} · <time datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->translatedFormat('d M Y, H:i') }}</time></small>
                    </li>
                @empty
                    <li>{{ __('dashboard.no_role_changes_recorded') }}</li>
                @endforelse
            </ul>
        </aside>
</div>
@endsection
