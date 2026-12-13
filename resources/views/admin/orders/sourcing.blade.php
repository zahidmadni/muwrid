{{-- Admin view of each vendor's response to this order. Needs $sourcing, $vendorOptions. --}}
@if($sourcing->isNotEmpty())
<section class="pa-sourcing" aria-labelledby="sourcing-title">
    <div class="pa-sourcing-head">
        <h2 id="sourcing-title"><x-icon name="building"/>{{ __('procurement-actions.sourcing') }}</h2>
        <p class="pa-muted">{{ __('procurement-actions.sourcing_hint') }}</p>
    </div>
    @foreach($sourcing as $task)
        @php
            $vendorName = app()->isLocale('ar') ? $task->vendor->name_ar : $task->vendor->name_en;
            $state = match (true) {
                (bool) $task->cancelled_at => 'cancelled',
                $task->reason === 'reassigned' => 'reassigned',
                in_array($task->fulfillment_status, ['ready_for_pickup', 'partially_ready'], true) => 'ready_for_pickup',
                ! $task->closed_at => 'open',
                $task->reason === 'acknowledged' => 'acknowledged',
                default => 'closed',
            };
            $pending = $task->changes->where('status', 'pending')->count();
            $canReassign = $state !== 'reassigned' && $task->pickups->isEmpty()
                && in_array($order->status, ['pending', 'approved', 'processing'], true);
            $reassignErrors = $errors->getBag('reassign'.$task->id);
        @endphp
        <article class="panel pa-panel pa-vendor" id="sourcing-{{ $task->id }}">
            <header class="pa-head">
                <h3><a class="text-link" href="{{ route('admin.vendors.show', $task->vendor) }}"><bdi>{{ $vendorName }}</bdi></a></h3>
                <div class="pa-head-tags">
                    @if($pending)<span class="pa-badge pa-badge-pending">{{ trans_choice('procurement-actions.pending_count', $pending) }}</span>@endif
                    <span class="pa-badge pa-state-{{ $state }}">{{ __('procurement-actions.state.'.$state) }}</span>
                    @if($task->expected_ready_on)
                        <span class="pa-chip"><x-icon name="calendar"/>{{ __('procurement-actions.expected') }}: {{ $task->expected_ready_on->translatedFormat('d M Y') }}</span>
                    @endif
                </div>
            </header>
            @php($snap = $task->vendor_snapshot ?? [])
            @php($dueErrors = $errors->getBag('due'.$task->id))
            <details class="pa-disclosure pa-record" @if($dueErrors->any()) open @endif>
                <summary><x-icon name="file"/>{{ __('procurement-actions.record.title') }} <bdi class="pa-record-number">{{ $task->number }}</bdi>
                    <span class="pa-badge pa-status-{{ $task->status }}">{{ __('procurement-actions.status.'.$task->status) }}</span></summary>
                <div class="pa-record-body">
                    <dl class="pa-record-grid">
                        <div><dt>{{ __('procurement-actions.record.number') }}</dt><dd><bdi>{{ $task->number }}</bdi></dd></div>
                        <div><dt>{{ __('procurement-actions.record.status') }}</dt><dd>{{ __('procurement-actions.status.'.$task->status) }}</dd></div>
                        <div><dt>{{ __('procurement-actions.record.created') }}</dt><dd>{{ $task->created_at->translatedFormat('d M Y · H:i') }}</dd></div>
                        <div><dt>{{ __('procurement-actions.record.due') }}</dt><dd>{{ $task->requested_fulfillment_date?->translatedFormat('d M Y') ?? '—' }}</dd></div>
                        @if($task->expected_ready_on)
                            <div><dt>{{ __('procurement-actions.expected') }}</dt><dd>{{ $task->expected_ready_on->translatedFormat('d M Y') }}</dd></div>
                        @endif
                        <div><dt>{{ __('procurement-actions.record.contact') }}</dt><dd>
                            @if(! empty($snap['mobile']))<a class="text-link" href="tel:{{ $snap['mobile'] }}"><bdi>{{ $snap['mobile'] }}</bdi></a>@else — @endif
                            @if(! empty($snap['whatsapp']) && $snap['whatsapp'] !== ($snap['mobile'] ?? null))<br><small>WhatsApp <bdi>{{ $snap['whatsapp'] }}</bdi></small>@endif
                            @if(! empty($snap['email']))<br><small><bdi>{{ $snap['email'] }}</bdi></small>@endif
                        </dd></div>
                        <div class="pa-record-wide"><dt>{{ __('procurement-actions.record.location') }}</dt><dd>
                            {{ collect([$snap['address'] ?? null, $snap['city'] ?? null])->filter()->implode(' · ') ?: '—' }}
                            @if(isset($snap['latitude'], $snap['longitude']))
                                <br><a class="text-link" target="_blank" rel="noopener" href="https://www.google.com/maps?q={{ $snap['latitude'] }},{{ $snap['longitude'] }}">{{ __('procurement-actions.record.map') }}</a>
                            @endif
                            <br><small class="pa-muted">{{ __('procurement-actions.record.snapshot_hint') }}</small>
                        </dd></div>
                    </dl>
                    @if($task->lines->isNotEmpty())
                        <div class="table-wrap"><table class="pa-record-lines">
                            <thead><tr><th>{{ __('procurement-actions.record.product') }}</th><th>SKU</th><th>{{ __('procurement-actions.requested_qty') }}</th>
                                <th>{{ __('procurement-actions.record.selling_price') }}</th><th>{{ __('procurement-actions.record.vendor_cost') }}</th></tr></thead>
                            <tbody>
                            @foreach($task->lines as $line)
                                <tr><td>{{ $line->name }}</td><td><bdi>{{ $line->product?->sku ?? '—' }}</bdi></td><td>{{ $line->requestedQuantity() }}</td>
                                    <td><x-riyal-amount :amount="$line->price / 100" :decimals="2"/></td>
                                    <td>@if($line->vendor_cost !== null)<x-riyal-amount :amount="$line->vendor_cost / 100" :decimals="2"/>@else — @endif</td></tr>
                            @endforeach
                            </tbody>
                        </table></div>
                    @endif
                    <form class="pa-form pa-due" method="post" action="{{ route('admin.procurements.due-date', $task->id) }}">
                        @csrf @method('PATCH')
                        <label>{{ __('procurement-actions.record.change_due') }}
                            <input type="date" name="requested_fulfillment_date" required min="{{ $task->created_at->toDateString() }}"
                                value="{{ old('requested_fulfillment_date', $task->requested_fulfillment_date?->toDateString()) }}"></label>
                        <button class="btn btn-secondary">{{ __('procurement-actions.record.save_due') }}</button>
                        @foreach($dueErrors->all() as $message)<p class="pa-error">{{ $message }}</p>@endforeach
                    </form>
                </div>
            </details>
            @if($task->cancelled_at)
                <div class="pa-banner pa-banner-cancelled">
                    <strong>{{ __('procurement-actions.reasons.'.$task->cancel_reason) }}</strong>
                    @if($task->cancel_note)<p>{{ $task->cancel_note }}</p>@endif
                    <time>{{ $task->cancelled_at->translatedFormat('d M Y · H:i') }}</time>
                </div>
            @endif
            @include('procurement-changes', ['reviewable' => true])
            @if($canReassign && $vendorOptions->where('id', '!=', $task->vendor_id)->isNotEmpty())
                <details class="pa-disclosure" @if($reassignErrors->any() || $task->cancelled_at) open @endif>
                    <summary>{{ __('procurement-actions.reassign') }}</summary>
                    <form class="pa-form pa-reassign" method="post" action="{{ route('admin.procurements.reassign', $task->id) }}">
                        @csrf
                        <p class="pa-muted">{{ __('procurement-actions.reassign_hint') }}</p>
                        <div class="pa-row">
                            <label>{{ __('procurement-actions.choose_vendor') }}
                                <select name="vendor_id" required>
                                    <option value="">—</option>
                                    @foreach($vendorOptions as $option)
                                        @continue($option->id === $task->vendor_id)
                                        <option value="{{ $option->id }}">{{ app()->isLocale('ar') ? $option->name_ar : $option->name_en }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <div class="pa-end"><button class="btn btn-primary">{{ __('procurement-actions.reassign_button') }}</button></div>
                        </div>
                        @foreach($reassignErrors->all() as $message)<p class="pa-error">{{ $message }}</p>@endforeach
                    </form>
                </details>
            @endif
            @include('procurement-comments', ['commentRoute' => 'admin.procurements.comment', 'fileRoute' => 'admin.procurements.file', 'bag' => 'comment'.$task->id])
        </article>
    @endforeach
</section>
@endif
