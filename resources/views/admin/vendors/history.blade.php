{{-- Vendor history tabs. Needs $vendor, $historyTab, $history (paginator from VendorHistory). --}}
@php($fmt = fn ($date) => $date?->timezone(config('procurement.timezone'))->translatedFormat('d M Y · H:i') ?? '—')
<section class="buyer-surface vh" id="vendor-history" aria-labelledby="vendor-history-title">
    <header class="buyer-surface-header">
        <h2 id="vendor-history-title">{{ __('vendors.log.title') }}</h2><span class="buyer-symbol"><x-icon name="clock" size="19"/></span>
    </header>
    <nav class="vh-tabs" aria-label="{{ __('vendors.log.title') }}">
        @foreach(\App\Services\VendorHistory::TABS as $tab)
            <a href="{{ route('admin.vendors.show', [$vendor, 'history' => $tab]) }}#vendor-history" @class(['vh-tab', 'is-active' => $tab === $historyTab])
               @if($tab === $historyTab) aria-current="page" @endif>{{ __('vendors.log.tabs.'.$tab) }}</a>
        @endforeach
    </nav>
    @if($history->isEmpty())
        <p class="buyer-rfq-empty">{{ __('vendors.log.empty') }}</p>
    @else
    <div class="table-wrap">
        <table class="vh-table">
            @switch($historyTab)
                @case('procurements')
                    <thead><tr><th>{{ __('procurement-actions.record.number') }}</th><th>{{ __('vendors.log.order') }}</th><th>{{ __('procurement-actions.record.status') }}</th>
                        <th>{{ __('procurement-actions.record.created') }}</th><th>{{ __('procurement-actions.record.due') }}</th><th>{{ __('procurement-actions.expected') }}</th></tr></thead>
                    <tbody>@foreach($history as $task)
                        <tr><td><bdi>{{ $task->number }}</bdi></td>
                            <td>@if($task->order)<a class="text-link" href="{{ route('admin.orders.show', $task->order_id) }}"><bdi>{{ $task->order->number }}</bdi></a>@else — @endif</td>
                            <td><span class="pa-badge pa-status-{{ $task->status }}">{{ __('procurement-actions.status.'.$task->status) }}</span></td>
                            <td>{{ $fmt($task->created_at) }}</td><td>{{ $task->requested_fulfillment_date?->translatedFormat('d M Y') ?? '—' }}</td>
                            <td>{{ $task->expected_ready_on?->translatedFormat('d M Y') ?? '—' }}</td></tr>
                    @endforeach</tbody>
                    @break
                @case('cancellations')
                    <thead><tr><th>{{ __('procurement-actions.record.number') }}</th><th>{{ __('vendors.log.order') }}</th><th>{{ __('vendors.log.reason') }}</th>
                        <th>{{ __('vendors.log.note') }}</th><th>{{ __('vendors.log.by') }}</th><th>{{ __('vendors.log.when') }}</th></tr></thead>
                    <tbody>@foreach($history as $task)
                        <tr><td><bdi>{{ $task->number }}</bdi></td><td><bdi>{{ $task->order?->number }}</bdi></td>
                            <td>{{ $task->cancel_reason ? __('procurement-actions.reasons.'.$task->cancel_reason) : '—' }}</td>
                            <td class="vh-note">{{ $task->cancel_note ?: '—' }}</td><td>{{ $task->canceller?->name ?? '—' }}</td><td>{{ $fmt($task->cancelled_at) }}</td></tr>
                    @endforeach</tbody>
                    @break
                @case('pickups')
                    <thead><tr><th>{{ __('pickups.number') }}</th><th>{{ __('vendors.log.reference') }}</th><th>{{ __('procurement-actions.record.status') }}</th>
                        <th>{{ __('pickups.driver') }}</th><th>{{ __('vendors.log.when') }}</th><th>{{ __('pickups.delivered') }}</th></tr></thead>
                    <tbody>@foreach($history as $pickup)
                        <tr><td><a class="text-link" href="{{ route('pickups.show', $pickup->id) }}"><bdi>{{ $pickup->number }}</bdi></a></td>
                            <td><bdi>{{ $pickup->vendorReturn?->number ?? $pickup->procurement?->order?->number ?? '—' }}</bdi></td>
                            <td>{{ __('pickups.'.$pickup->status) }}</td><td>{{ $pickup->courier?->name ?? '—' }}</td>
                            <td>{{ $fmt($pickup->created_at) }}</td><td>{{ $fmt($pickup->delivered_at) }}</td></tr>
                    @endforeach</tbody>
                    @break
                @case('returns')
                    <thead><tr><th>{{ __('returns.number') }}</th><th>{{ __('returns.reason') }}</th><th>{{ __('procurement-actions.record.status') }}</th>
                        <th>{{ __('vendors.log.units') }}</th><th>{{ __('vendors.log.when') }}</th></tr></thead>
                    <tbody>@foreach($history as $return)
                        <tr><td><a class="text-link" href="{{ route('admin.returns.show', $return->id) }}"><bdi>{{ $return->number }}</bdi></a></td>
                            <td>{{ __('returns.reasons.'.$return->reason) }}</td><td>{{ __('returns.status.'.$return->status) }}</td>
                            <td>{{ (int) $return->lines_sum_quantity }}</td><td>{{ $fmt($return->created_at) }}</td></tr>
                    @endforeach</tbody>
                    @break
                @case('notifications')
                    <thead><tr><th>{{ __('procurement-actions.record.number') }}</th><th>{{ __('vendors.log.notice') }}</th><th>{{ __('vendors.log.channel') }}</th>
                        <th>{{ __('vendors.log.attempts') }}</th><th>{{ __('vendors.log.when') }}</th></tr></thead>
                    <tbody>@foreach($history as $notice)
                        <tr><td><bdi>{{ $notice->procurement?->number }}</bdi> <small class="muted"><bdi>{{ $notice->procurement?->order?->number }}</bdi></small></td>
                            <td>{{ $notice->sequence ? __('procurement.reminder', ['count' => $notice->sequence]) : __('procurement.new') }}</td>
                            <td>{{ __('vendors.log.states.'.$notice->state) }}</td>
                            <td>@forelse($notice->attemptsLog as $attempt)
                                    <span @class(['vh-attempt', 'is-failed' => $attempt->state === 'failed'])>{{ __('vendors.log.states.'.$attempt->state) }}@if($attempt->error) · <bdi>{{ $attempt->error }}</bdi>@endif · {{ $attempt->created_at->timezone(config('procurement.timezone'))->format('d/m H:i') }}</span>
                                @empty — @endforelse</td>
                            <td>{{ $fmt($notice->created_at) }}</td></tr>
                    @endforeach</tbody>
                    @break
                @case('changes')
                    <thead><tr><th>{{ __('vendors.log.action') }}</th><th>{{ __('vendors.log.field') }}</th><th>{{ __('vendors.log.old_new') }}</th>
                        <th>{{ __('vendors.log.by') }}</th><th>{{ __('vendors.log.when') }}</th></tr></thead>
                    <tbody>@foreach($history as $action)
                        @php($rows = \App\Services\VendorHistory::diff($action))
                        <tr>@php($actionKey = 'vendors.log.actions.'.str_replace('.', '_', $action->action))
                        <td>{{ \Illuminate\Support\Facades\Lang::has($actionKey) ? __($actionKey) : $action->action }}</td>
                            <td colspan="2">@forelse($rows as [$field, $old, $new])
                                    <div class="vh-diff"><strong>{{ \Illuminate\Support\Str::headline($field) }}</strong>
                                        <span><bdi>{{ \App\Services\VendorHistory::show($old) }}</bdi> → <bdi>{{ \App\Services\VendorHistory::show($new) }}</bdi></span></div>
                                @empty — @endforelse</td>
                            <td>{{ $action->actor?->name ?? __('vendors.log.system') }}</td><td>{{ $fmt($action->created_at) }}</td></tr>
                    @endforeach</tbody>
                    @break
            @endswitch
        </table>
    </div>
    {{ $history->links() }}
    @endif
</section>
