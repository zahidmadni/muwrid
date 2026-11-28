@extends('layouts.admin')
@section('title', __('Platform roles'))

@section('content')
<div class="page-heading">
    <h1>{{ __('Platform roles') }}</h1>
</div>
<form method="GET" action="{{ route('admin.platform-roles.index') }}" class="market-filters">
    <label>
        {{ __('Search roles') }}
        <input type="search" name="q" value="{{ request('q') }}">
    </label>
    <button class="btn btn-primary">{{ __('Search') }}</button>
</form>
<section class="panel panel-body">
    <h2>{{ __('Create role') }}</h2>
    <form method="POST" action="{{ route('admin.platform-roles.store') }}" class="admin-form">
        @csrf
        <label>{{ __('Role name') }} <input name="name" maxlength="60" required></label>
        @include('admin.platform-roles.permissions', ['selected' => collect()])
        <button class="btn btn-primary">{{ __('Create role') }}</button>
    </form>
</section>
@foreach($roles as $role)
    <section class="panel panel-body">
        <h2>{{ $role->name }}</h2>
        <p>{{ __('Assigned users: :count', ['count' => $role->users_count]) }}</p>
        @can('manage-platform-role', $role)
            <form method="POST" action="{{ route('admin.platform-roles.update', $role) }}" class="admin-form">
                @csrf
                @method('PUT')
                <label>{{ __('Role name') }} <input name="name" value="{{ $role->name }}" maxlength="60" required></label>
                @include('admin.platform-roles.permissions', ['selected' => $role->permissions->pluck('name')])
                <button class="btn btn-primary">{{ __('Save changes') }}</button>
            </form>
            <form method="POST" action="{{ route('admin.platform-roles.assign', $role) }}" class="admin-form">
                @csrf
                @method('PUT')
                <label>{{ __('Email address') }} <input type="email" name="email" maxlength="255" required></label>
                <label>{{ __('Action') }}
                    <select name="assigned" required>
                        <option value="">{{ __('Select') }}</option>
                        <option value="1">{{ __('Assign role') }}</option>
                        <option value="0">{{ __('Revoke role') }}</option>
                    </select>
                </label>
                <button class="btn btn-secondary">{{ __('Update assignment') }}</button>
            </form>
        @else
            <p>{{ __('This role is protected.') }}</p>
        @endcan
    </section>
@endforeach
{{ $roles->links() }}

<section class="panel panel-body">
    <h2>{{ __('Recent role changes') }}</h2>
    @forelse($activity as $entry)
        <p>
            {{ __('platform-access.activity.'.$entry->action) }}
            · {{ $entry->description }}
            · {{ $entry->actor?->name ?? __('Command line') }}
            · {{ $entry->created_at->translatedFormat('d M Y, H:i') }}
            @isset($entry->changes['user_id'])
                · {{ __('User ID: :id', ['id' => $entry->changes['user_id']]) }}
            @endisset
        </p>
    @empty
        <p>{{ __('No role changes recorded.') }}</p>
    @endforelse
</section>
@endsection
