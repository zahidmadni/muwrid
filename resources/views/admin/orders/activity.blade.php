@extends('layouts.admin')
@section('title', __('order-activity.title'))

@push('styles')
    @include('admin.partials.activity-styles')
@endpush

@section('content')
@php
    $tag = fn ($action) => match ($action) { 'order.imported' => 'imported', 'order.created' => 'created', 'order.edited' => 'edited', default => 'status' };
    $status = fn ($value) => __('order-workspace.statuses.'.$value) !== 'order-workspace.statuses.'.$value ? __('order-workspace.statuses.'.$value) : $value;
@endphp
<div class="oa">
    <header class="page-heading">
        <div>
            <a class="text-link" href="{{ route('admin.orders.index') }}">{{ __('order-activity.back') }}</a>
            <h2>{{ __('order-activity.title') }}</h2>
            <p>{{ __('order-activity.intro') }}</p>
        </div>
    </header>

    <section class="oa-card">
        <form method="GET" action="{{ route('admin.orders.activity') }}" class="oa-filters">
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('order-activity.search') }}" aria-label="{{ __('order-activity.search') }}">
            <select name="type" aria-label="{{ __('order-activity.what') }}">
                <option value="">{{ __('order-activity.all') }}</option>
                @foreach (['imported', 'created', 'edited', 'status'] as $type)
                    <option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ __('order-activity.'.$type) }}</option>
                @endforeach
            </select>
            @if (!empty($filters['batch']))
                <input type="hidden" name="batch" value="{{ $filters['batch'] }}">
                <span class="oa-batch">{{ __('order-activity.batch') }} <bdi>{{ \Illuminate\Support\Str::limit($filters['batch'], 8, '') }}</bdi></span>
            @endif
            <button class="btn btn-secondary">{{ __('order-activity.filter') }}</button>
            @if (array_filter($filters))
                <a class="btn btn-light" href="{{ route('admin.orders.activity') }}">{{ __('order-activity.clear') }}</a>
            @endif
        </form>
    </section>

    <section class="oa-card">
        <div class="table-wrap">
            <table>
                <thead><tr>
                    <th scope="col">{{ __('order-activity.when') }}</th>
                    <th scope="col">{{ __('order-activity.who') }}</th>
                    <th scope="col">{{ __('order-activity.what') }}</th>
                    <th scope="col">{{ __('order-activity.order') }}</th>
                    <th scope="col">{{ __('order-activity.details') }}</th>
                </tr></thead>
                <tbody>
                    @forelse ($entries as $entry)
                        @php($changes = $entry->changes ?? [])
                        <tr>
                            <td><time datetime="{{ $entry->created_at?->toIso8601String() }}">{{ $entry->created_at?->translatedFormat('M j, Y g:i A') }}</time></td>
                            <td>{{ $entry->actor?->name ?? __('order-activity.system') }}</td>
                            <td><span class="oa-tag oa-tag-{{ $tag($entry->action) }}">{{ __('order-activity.actions.'.\Illuminate\Support\Str::after($entry->action, 'order.')) }}</span></td>
                            <td>
                                @if ($entry->subject)
                                    <a class="text-link" href="{{ route('admin.orders.show', $entry->subject) }}"><bdi>{{ $entry->subject->number }}</bdi></a>
                                    @if ($entry->subject->reference)<small>{{ __('order-workspace.reference') }} <bdi>{{ $entry->subject->reference }}</bdi></small>@endif
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                @if ($entry->action === 'order.status_updated')
                                    {{ __('order-activity.status_change', ['from' => $status($changes['before'] ?? '—'), 'to' => $status($changes['after'] ?? '—')]) }}
                                @elseif ($entry->action === 'order.edited')
                                    @foreach (\App\Services\AdminOrderEditor::describe($changes) as $line)<div>{{ $line }}</div>@endforeach
                                @else
                                    @if (!empty($changes['buyer'])){{ $changes['buyer'] }}@if (!empty($changes['company'])) · {{ $changes['company'] }}@endif @endif
                                    @if (!empty($changes['lines']))<small>{{ trans_choice('order-activity.lines', $changes['lines']) }}</small>@endif
                                    @if (!empty($changes['import_file']))
                                        <small>{{ __('order-activity.file') }}: <bdi>{{ $changes['import_file'] }}</bdi>
                                            @if (!empty($changes['import_batch']))· <a class="text-link" href="{{ route('admin.orders.activity', ['batch' => $changes['import_batch']]) }}">{{ __('order-activity.batch') }}</a>@endif
                                        </small>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="oa-empty">{{ __('order-activity.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $entries->links() }}
    </section>
</div>
@endsection
