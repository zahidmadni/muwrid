@extends('layouts.admin')
@section('title', __('order-activity.title'))

@push('styles')
<style>
    .oa { display: grid; gap: 16px; }
    .oa-card { background: #fff; border: 1px solid #e3e9e5; border-radius: 12px; padding: 16px; }
    .oa .oa-filters { display: flex !important; flex-direction: row; flex-wrap: wrap; gap: 8px; align-items: center; }
    .oa .oa-filters > * { width: auto; margin: 0; }
    .oa .oa-filters select { flex: 0 0 200px; }
    .oa-filters input, .oa-filters select { min-height: 38px; border: 1px solid #d7e0db; border-radius: 8px; padding: 6px 10px; font: inherit; font-size: 13px; background: #fff; }
    .oa-filters input { flex: 1 1 240px; max-width: 360px; }
    .oa-batch { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; background: #eef7f1; color: #11683f; font-size: 12px; font-weight: 650; }
    .oa table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .oa th { text-align: start; font-size: 11px; color: #5d6b65; font-weight: 700; padding: 10px; border-bottom: 1px solid #e3e9e5; white-space: nowrap; background: #f7f9f8; }
    .oa td { padding: 10px; border-bottom: 1px solid #eef2ef; vertical-align: top; }
    .oa td small { display: block; color: #5d6b65; font-size: 11px; margin-top: 2px; }
    .oa-tag { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; white-space: nowrap; }
    .oa-tag-imported { background: #eaf1fd; color: #1f4fa3; }
    .oa-tag-created { background: #eef7f1; color: #11683f; }
    .oa-tag-status { background: #fff6e5; color: #8a5a00; }
    .oa-empty { text-align: center; color: #5d6b65; padding: 28px; }
</style>
@endpush

@section('content')
@php
    $tag = fn ($action) => match ($action) { 'order.imported' => 'imported', 'order.created' => 'created', default => 'status' };
    $status = fn ($value) => __('order-workspace.statuses.'.$value) !== 'order-workspace.statuses.'.$value ? __('order-workspace.statuses.'.$value) : $value;
@endphp
<div class="oa">
    <header class="page-heading">
        <div>
            <a class="text-link" href="{{ route('orders') }}">{{ __('order-activity.back') }}</a>
            <h2>{{ __('order-activity.title') }}</h2>
            <p>{{ __('order-activity.intro') }}</p>
        </div>
    </header>

    <section class="oa-card">
        <form method="GET" action="{{ route('admin.orders.activity') }}" class="oa-filters">
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('order-activity.search') }}" aria-label="{{ __('order-activity.search') }}">
            <select name="type" aria-label="{{ __('order-activity.what') }}">
                <option value="">{{ __('order-activity.all') }}</option>
                @foreach (['imported', 'created', 'status'] as $type)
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
                            <td><time datetime="{{ $entry->created_at?->toIso8601String() }}">{{ $entry->created_at?->timezone(config('procurement.timezone'))->translatedFormat('M j, Y g:i A') }}</time></td>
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
