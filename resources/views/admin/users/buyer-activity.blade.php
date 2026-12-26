@extends('layouts.admin')
@section('title', __('buyer-activity.title'))

@push('styles')
    @include('admin.partials.activity-styles')
@endpush

@section('content')
@php
    $package = fn ($code) => __($packages[$code]['name'] ?? $code);
    $day = fn ($value) => \Illuminate\Support\Carbon::parse($value)->timezone(config('app.timezone'))->translatedFormat('d M Y');
    $tag = fn ($action) => match ($action) { 'user.created' => 'created', 'user.updated', 'user.verification_resent', 'user.price_changed' => 'imported', default => 'status' };
@endphp
<div class="oa">
    <header class="page-heading">
        <div>
            <a class="text-link" href="{{ $buyer ? route('admin.buyers.show', $buyer) : route('admin.buyers.index') }}">{{ $buyer?->name ?? __('buyer-directory.title') }}</a>
            <h2>{{ __('buyer-activity.title') }}</h2>
            <p>{{ __('buyer-activity.intro') }}</p>
        </div>
    </header>

    <section class="oa-card">
        <form method="GET" action="{{ route('admin.buyers.activity') }}" class="oa-filters">
            @if($buyer)
                <input type="hidden" name="buyer" value="{{ $buyer->id }}">
                <span class="oa-batch"><bdi>{{ $buyer->email }}</bdi></span>
            @else
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="120" placeholder="{{ __('buyer-activity.search') }}" aria-label="{{ __('buyer-activity.search') }}">
            @endif
            <select name="type" aria-label="{{ __('buyer-activity.what') }}">
                <option value="">{{ __('buyer-activity.all') }}</option>
                @foreach($types as $type)
                    <option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ __('buyer-activity.types.'.$type) }}</option>
                @endforeach
            </select>
            <button class="btn btn-secondary">{{ __('buyer-activity.filter') }}</button>
            @if(array_filter($filters))
                <a class="btn btn-light" href="{{ route('admin.buyers.activity') }}">{{ __('buyer-activity.clear') }}</a>
            @endif
        </form>
    </section>

    <section class="oa-card">
        <div class="table-wrap">
            <table>
                <thead><tr>
                    @foreach(['when', 'who', 'what', 'customer', 'details'] as $column)
                        <th scope="col">{{ __('buyer-activity.'.$column) }}</th>
                    @endforeach
                </tr></thead>
                <tbody>
                    @forelse($entries as $entry)
                        @php
                            $changes = $entry->changes ?? [];
                            $before = $changes['before'] ?? [];
                            $after = $changes['after'] ?? [];
                            $subject = $entry->subject;
                            $isUser = $subject instanceof \App\Models\User;
                        @endphp
                        <tr>
                            <td><time datetime="{{ $entry->created_at?->toIso8601String() }}">{{ $entry->created_at?->translatedFormat('M j, Y g:i A') }}</time></td>
                            <td>{{ $entry->actor?->name ?? ($entry->action === 'user.password_changed' && $subject ? $subject->name : __('buyer-activity.system')) }}</td>
                            <td><span class="oa-tag oa-tag-{{ $tag($entry->action) }}">{{ __('buyer-activity.actions.'.str_replace('.', '_', $entry->action)) }}</span></td>
                            <td>
                                @if($isUser)
                                    <a class="text-link" href="{{ route('admin.buyers.show', $subject) }}">{{ $subject->name }}</a><small><bdi>{{ $subject->email }}</bdi></small>
                                @else
                                    {{ $subject?->name ?? $changes['customer'] ?? '—' }}
                                    @if(!$subject && !empty($changes['company']))<small>{{ $changes['company'] }}</small>@endif
                                @endif
                            </td>
                            <td>
                                @if($entry->action === 'user.created')
                                    {{ $changes['company'] ?? '' }}
                                    @if($showPackages && !empty($changes['package']))
                                        <small>{{ __('buyer-directory.package') }}: {{ $package($changes['package']) }}</small>
                                        <small>{{ __('buyer-directory.expires_on') }}: {{ \Illuminate\Support\Carbon::parse($changes['expires_on'])->translatedFormat('d M Y') }}</small>
                                    @endif
                                @elseif($entry->action === 'user.updated')
                                    @foreach(['name', 'company', 'email', 'mobile', 'address'] as $field)
                                        @if(array_key_exists($field, $after) && ($before[$field] ?? null) !== $after[$field])
                                            <small>{{ __('buyer-directory.'.$field) }}: {{ __('buyer-activity.change', ['from' => $before[$field] ?? '—', 'to' => $after[$field] ?? '—']) }}</small>
                                        @endif
                                    @endforeach
                                    @if(array_key_exists('is_active', $after) && ($before['is_active'] ?? null) !== $after['is_active'])
                                        <small>{{ __('buyer-activity.'.($after['is_active'] ? 'activated' : 'deactivated')) }}</small>
                                    @endif
                                @elseif($entry->action === 'user.price_changed')
                                    @include('admin.users.price-change')
                                @elseif(str_starts_with($entry->action, 'subscription.'))
                                    @if(($before['plan'] ?? null) !== ($after['plan'] ?? null))
                                        <small>{{ __('buyer-directory.package') }}: {{ __('buyer-activity.change', ['from' => $package($before['plan'] ?? '—'), 'to' => $package($after['plan'] ?? '—')]) }}</small>
                                    @endif
                                    @if(!empty($after['access_granted_until']) && ($before['access_granted_until'] ?? null) !== $after['access_granted_until'])
                                        <small>{{ __('buyer-directory.expires_on') }}: {{ $day($after['access_granted_until']) }}</small>
                                    @endif
                                    @if(!empty($changes['reason']))<small>{{ $changes['reason'] }}</small>@endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="oa-empty">{{ __('buyer-activity.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $entries->links() }}
    </section>
</div>
@endsection
