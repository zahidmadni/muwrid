{{-- Vendor's response panel on their order page. Needs $task, $items. --}}
@php
    $canAct = \App\Services\ProcurementActions::vendorCanAct($task);
    $proposalErrors = $errors->getBag('proposal');
    $cancelErrors = $errors->getBag('cancel');
@endphp
<section class="panel bod-panel pa-panel" id="respond">
    <header class="pa-head">
        <h2><x-icon name="message"/>{{ __('procurement-actions.respond') }}</h2>
        @if($task->expected_ready_on)
            <span class="pa-chip"><x-icon name="calendar"/>{{ __('procurement-actions.expected') }}: {{ $task->expected_ready_on->translatedFormat('d M Y') }}</span>
        @endif
    </header>
    @if($task->cancelled_at)
        <div class="pa-banner pa-banner-cancelled">
            <strong>{{ __('procurement-actions.cancelled_banner') }} · {{ __('procurement-actions.reasons.'.$task->cancel_reason) }}</strong>
            @if($task->cancel_note)<p>{{ $task->cancel_note }}</p>@endif
            <time>{{ $task->cancelled_at->translatedFormat('d M Y · H:i') }}</time>
        </div>
    @elseif($canAct)
        <p class="pa-muted">{{ __('procurement-actions.respond_hint') }}</p>
        <details class="pa-disclosure" @if($proposalErrors->any()) open @endif>
            <summary>{{ __('procurement-actions.propose') }}</summary>
            <form class="pa-form" method="post" action="{{ route('procurements.propose', $task->id) }}">
                @csrf
                <p class="pa-muted">{{ __('procurement-actions.propose_hint') }} {{ __('procurement-actions.selling_price_locked') }}</p>
                <div class="bod-table-wrap">
                    <table class="bod-table pa-table">
                        <thead><tr>
                            <th scope="col">{{ __('buyer-order-details.product') }}</th>
                            <th scope="col">{{ __('procurement-actions.requested_qty') }}</th>
                            <th scope="col">{{ __('procurement-actions.new_qty') }}</th>
                            <th scope="col">{{ __('procurement-actions.your_cost') }}</th>
                            <th scope="col">{{ __('procurement-actions.new_cost') }}</th>
                        </tr></thead>
                        <tbody>
                        @foreach($items as $item)
                            <tr>
                                <td><bdi>{{ $item->name }}</bdi> <small class="pa-muted"><bdi>{{ $item->product?->sku }}</bdi></small></td>
                                <td><span class="bod-mobile-label">{{ __('procurement-actions.requested_qty') }}</span>{{ $item->requestedQuantity() }}</td>
                                <td><span class="bod-mobile-label">{{ __('procurement-actions.new_qty') }}</span>
                                    <input class="pa-input" type="number" min="0" max="{{ $item->vendorShare() }}" name="quantities[{{ $item->id }}]" value="{{ old('quantities.'.$item->id) }}" aria-label="{{ __('procurement-actions.new_qty') }} {{ $item->name }}"></td>
                                <td><span class="bod-mobile-label">{{ __('procurement-actions.your_cost') }}</span>{{ $item->vendor_cost === null ? __('procurement-actions.not_set') : number_format($item->vendor_cost / 100, 2) }}</td>
                                <td><span class="bod-mobile-label">{{ __('procurement-actions.new_cost') }}</span>
                                    <input class="pa-input" type="number" min="0" step="0.01" name="costs[{{ $item->id }}]" value="{{ old('costs.'.$item->id) }}" aria-label="{{ __('procurement-actions.new_cost') }} {{ $item->name }}"></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="pa-row">
                    <label>{{ __('procurement-actions.new_ready_on') }}
                        <input type="date" name="ready_on" min="{{ today()->toDateString() }}" value="{{ old('ready_on') }}">
                        <small class="pa-muted">{{ __('procurement-actions.ready_on') }}: {{ $task->expected_ready_on?->translatedFormat('d M Y') ?? __('procurement-actions.not_set') }}</small>
                    </label>
                    <label>{{ __('procurement-actions.note') }}
                        <textarea name="note" rows="2" maxlength="1000" placeholder="{{ __('procurement-actions.note_placeholder') }}">{{ $proposalErrors->any() ? old('note') : '' }}</textarea>
                    </label>
                </div>
                @foreach($proposalErrors->all() as $message)<p class="pa-error">{{ $message }}</p>@endforeach
                <div><button class="btn btn-primary">{{ __('procurement-actions.send_proposal') }}</button></div>
            </form>
        </details>
        <details class="pa-disclosure pa-danger" @if($cancelErrors->any()) open @endif>
            <summary>{{ __('procurement-actions.cancel') }}</summary>
            <form class="pa-form" method="post" action="{{ route('procurements.cancel', $task->id) }}">
                @csrf
                <p class="pa-muted">{{ __('procurement-actions.cancel_hint') }}</p>
                <div class="pa-row">
                    <label>{{ __('procurement-actions.cancel_reason') }}
                        <select name="reason" required>
                            <option value="">—</option>
                            @foreach(\App\Models\Procurement::CANCEL_REASONS as $reason)
                                <option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ __('procurement-actions.reasons.'.$reason) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>{{ __('procurement-actions.cancel_note') }}
                        <textarea name="note" rows="2" maxlength="1000">{{ $cancelErrors->any() ? old('note') : '' }}</textarea>
                        <small class="pa-muted">{{ __('procurement-actions.cancel_note_required') }}</small>
                    </label>
                </div>
                @foreach($cancelErrors->all() as $message)<p class="pa-error">{{ $message }}</p>@endforeach
                <div><button class="btn btn-danger">{{ __('procurement-actions.confirm_cancel') }}</button></div>
            </form>
        </details>
    @endif
    @include('procurement-changes', ['reviewable' => false])
    @include('procurement-comments', ['commentRoute' => 'procurements.comment', 'fileRoute' => 'procurements.file', 'bag' => 'comment'])
</section>
