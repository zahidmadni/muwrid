@extends('layouts.app')
@section('title', $pickup->number)
@push('styles')
    @include('pickups.styles')
@endpush
@section('content')
@php($origin = $pickup->origin)
@php($zone = config('procurement.timezone'))
<div class="pickup-page">
    <a class="text-link" href="{{ route('pickups.index') }}">{{ __('pickups.title') }}</a>
    <header class="pickup-id">
        <h1><bdi>{{ $pickup->number }}</bdi></h1>
        <span class="pickup-state {{ $pickup->status }}">{{ __('pickups.'.$pickup->status) }}</span>
        @if($pickup->isReturn())
            <span class="pickup-state pickup-direction is-return"><x-icon name="transfer" size="14"/>{{ __('returns.pickup_return') }}</span>
        @elseif($pickup->isDelivery())
            <span class="pickup-state pickup-direction"><x-icon name="truck" size="14"/>{{ __('fulfilment.customer_delivery') }}</span>
        @elseif($pickup->vendor_return_id)
            <span class="pickup-state pickup-direction"><x-icon name="refresh" size="14"/>{{ __('returns.pickup_replacement') }}</span>
        @endif
    </header>
    @if($pickup->isReturn())
        <div class="pickup-alert is-info" role="note">
            <strong>{{ __('returns.pickup_return_hint', ['number' => $pickup->vendorReturn?->number ?? '—']) }}</strong>
        </div>
    @endif
    @if($manage && $pickup->status === 'exception')
        @php($problem = $pickup->events->where('type', 'exception')->last())
        <div class="pickup-alert" role="alert">
            <strong>{{ __('pickups.alert.exception', ['reason' => $pickup->exception_reason ? __('pickups.problems.'.$pickup->exception_reason) : '—']) }}</strong>
            @if($problem?->note)<p dir="auto">{{ $problem->note }}</p>@endif
            <small>{{ __('pickups.alert.fix') }}</small>
        </div>
    @endif
    @if($manage && $pickup->reassign_requested_at)
        @php($ask = $pickup->events->where('type', 'reassign_requested')->last())
        <div class="pickup-alert" role="alert">
            <strong>{{ __('pickups.alert.reassign', ['name' => $pickup->courier?->name ?? '—', 'time' => $pickup->reassign_requested_at->timezone($zone)->translatedFormat('d M Y · H:i')]) }}</strong>
            @if($ask?->note)<p dir="auto">{{ $ask->note }}</p>@endif
            <small>{{ __('pickups.alert.fix') }}</small>
        </div>
    @endif
    <div class="pickup-layout">
        <div>
            <section class="panel">
                <h2><x-icon name="truck"/>{{ __('pickups.details') }}</h2>
                <dl>
                    @if($pickup->procurement)
                    <div><dt>{{ __('pickups.reference') }}</dt><dd>#{{ $pickup->procurement_id }}</dd></div>
                    <div><dt>{{ __('dashboard.order') }}</dt><dd>
                        @if($manage || request()->attributes->has('catalogueVendor'))
                            <a class="text-link" href="{{ route('orders.show',$pickup->procurement->order_id) }}">{{ $pickup->procurement->order->number }}</a>
                        @else
                            {{ $pickup->procurement->order->number }}
                        @endif
                    </dd></div>
                    @endif
                    @if($pickup->isDelivery() && $pickup->order)
                    <div><dt>{{ __('dashboard.order') }}</dt><dd>
                        @if($manage)<a class="text-link" href="{{ route('admin.orders.show', $pickup->order_id) }}"><bdi>{{ $pickup->order->number }}</bdi></a>@else<bdi>{{ $pickup->order->number }}</bdi>@endif
                    </dd></div>
                    @if($pickup->receiver_name)
                    <div><dt>{{ __('fulfilment.received_by_label') }}</dt><dd>{{ $pickup->receiver_name }}@if($pickup->delivered_at) · {{ $pickup->delivered_at->timezone($zone)->translatedFormat('d M Y · H:i') }}@endif</dd></div>
                    @endif
                    @endif
                    @if($pickup->vendorReturn)
                    <div><dt>{{ __('returns.number') }}</dt><dd>
                        @if($manage)
                            <a class="text-link" href="{{ route('admin.returns.show', $pickup->vendor_return_id) }}"><bdi>{{ $pickup->vendorReturn->number }}</bdi></a>
                        @elseif(request()->attributes->has('catalogueVendor'))
                            <a class="text-link" href="{{ route('vendor-returns.show', $pickup->vendor_return_id) }}"><bdi>{{ $pickup->vendorReturn->number }}</bdi></a>
                        @else
                            <bdi>{{ $pickup->vendorReturn->number }}</bdi>
                        @endif
                    </dd></div>
                    @endif
                    <div><dt>{{ __('pickups.sla') }}</dt><dd>{{ $pickup->sla_minutes ?? '—' }}</dd></div>
                    <div><dt>{{ __('pickups.target') }}</dt><dd>{{ $pickup->due_at?->timezone($zone)->translatedFormat('d M Y · H:i T') ?? __('pickups.no_sla') }}</dd></div>
                </dl>
                @if($pickup->instructions)
                    <h3 style="margin-top:16px">{{ __('pickups.instructions') }}</h3>
                    <p class="pickup-notes" dir="auto">{{ $pickup->instructions }}</p>
                @endif
            </section>
            <section class="panel">
                <h2><x-icon name="box"/>{{ __('pickups.contents') }}</h2>
                <div class="table-wrap">
                    <table>
                        <thead><tr>
                            @foreach(['buyer-order-details.product','buyer-order-details.sku','buyer-order-details.qty','pickups.units','pickups.unit_weight','pickups.size'] as $label)
                                <th>{{ __($label) }}</th>
                            @endforeach
                        </tr></thead>
                        <tbody>
                        @foreach($pickup->contents as $line)
                            <tr>
                                <td>{{ $line['name'] }}</td><td><bdi>{{ $line['sku'] }}</bdi></td><td>{{ $line['quantity'] }}</td>
                                <td>{{ $line['units_per_carton'] ?? '—' }}</td><td>{{ $line['weight_kg'] ?? '—' }}</td>
                                <td><bdi>{{ $line['length_cm'] ?? '—' }} × {{ $line['width_cm'] ?? '—' }} × {{ $line['height_cm'] ?? '—' }}</bdi></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
            <section class="panel">
                <h2><x-icon name="layers"/>{{ __('pickups.packaging') }}</h2>
                <dl>
                    <div><dt>{{ __('pickups.cartons') }}</dt><dd>{{ $pickup->cartons ?? '—' }}</dd></div>
                    <div><dt>{{ __('pickups.weight') }}</dt><dd>{{ $pickup->weight_kg ?? '—' }}</dd></div>
                    <div><dt>{{ __('pickups.dimensions') }}</dt><dd>{{ $pickup->dimensions ?? '—' }}</dd></div>
                </dl>
            </section>
            @include('pickups.timeline')
        </div>
        <div>
            @if($grn || $canReceive)
                <section class="panel pickup-receive">
                    <h2><x-icon name="inbound"/>{{ __('receiving.title') }}</h2>
                    @if($grn)
                        <p class="pickup-hint"><bdi>{{ $grn->number }}</bdi> · {{ __('receiving.status.'.$grn->status) }}</p>
                        <a class="btn btn-primary pickup-big-btn" href="{{ route('admin.inbound.receiving-notes.show', $grn->id) }}">{{ __($grn->status === 'completed' ? 'receiving.open' : 'receiving.continue') }}</a>
                    @else
                        <p class="pickup-hint">{{ __('receiving.receive_hint') }}</p>
                        <form method="post" action="{{ route('admin.inbound.receiving-notes.start', $pickup->id) }}">
                            @csrf
                            <button class="btn btn-primary pickup-big-btn"><x-icon name="inbound"/>{{ __('receiving.receive') }}</button>
                        </form>
                    @endif
                </section>
            @endif
            @if($courierView)
                @include('pickups.courier-actions')
            @endif
            <section class="panel pickup-origin">
                <h2><x-icon name="pin"/>{{ __('pickups.origin') }}</h2>
                <strong>{{ $origin['name_'.app()->getLocale()] }}</strong>
                <p>{{ implode(', ',array_filter([$origin['address'],$origin['city'],$origin['country']])) ?: '—' }}</p>
                @if($origin['latitude'] !== null && $origin['longitude'] !== null)
                    <a class="text-link" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/search/?api=1&amp;query={{ $origin['latitude'] }},{{ $origin['longitude'] }}">{{ __('pickups.pin') }} · <bdi>{{ $origin['latitude'] }}, {{ $origin['longitude'] }}</bdi></a>
                @endif
                @if($showPhone && ! empty($origin['mobile']))
                    <a class="text-link" href="tel:{{ preg_replace('/[^+0-9]/','',$origin['mobile']) }}"><x-icon name="phone"/><bdi>{{ $origin['mobile'] }}</bdi></a>
                @endif
                @if($origin['premises_photo'] ?? null)
                    <img src="{{ route('pickups.photo',$pickup) }}" alt="{{ __('pickups.photo') }}" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                    <small hidden>{{ __('pickups.photo_unavailable') }}</small>
                @endif
            </section>
            @if(($pickup->isReturn() || $pickup->isDelivery()) && $pickup->destination)
                @php($to = $pickup->destination)
                <section class="panel pickup-origin pickup-destination">
                    <h2><x-icon name="pin"/>{{ $pickup->isDelivery() ? __('fulfilment.deliver_to') : __('returns.destination') }}</h2>
                    <strong>{{ $to['name_'.app()->getLocale()] ?? $to['name_en'] ?? '—' }}</strong>
                    @if(! empty($to['contact']))<span>{{ $to['contact'] }}@if(! empty($to['department'])) · {{ $to['department'] }}@endif</span>@endif
                    <p>{{ implode(', ', array_filter([$to['address'] ?? null, $to['city'] ?? null, $to['country'] ?? null])) ?: '—' }}</p>
                    @if(($to['latitude'] ?? null) !== null && ($to['longitude'] ?? null) !== null)
                        <a class="text-link" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/search/?api=1&amp;query={{ $to['latitude'] }},{{ $to['longitude'] }}">{{ __('pickups.pin') }} · <bdi>{{ $to['latitude'] }}, {{ $to['longitude'] }}</bdi></a>
                    @endif
                    @if($showPhone && ! empty($to['mobile']))
                        <a class="text-link" href="tel:{{ preg_replace('/[^+0-9]/','',$to['mobile']) }}"><x-icon name="phone"/><bdi>{{ $to['mobile'] }}</bdi></a>
                    @endif
                </section>
            @endif
            <section class="panel">
                <h2><x-icon name="users"/>{{ __('pickups.assignment') }}</h2>
                <dl>
                    @if($pickup->shippingCompany)
                        <div><dt>{{ __('pickups.carrier') }}</dt><dd>{{ $pickup->shippingCompany->name() }}</dd></div>
                        <div><dt>{{ __('pickups.tracking_number') }}</dt><dd>
                            @if($link = $pickup->trackingLink())
                                <a class="text-link" target="_blank" rel="noopener noreferrer" href="{{ $link }}"><bdi>{{ $pickup->tracking_number }}</bdi></a>
                            @else
                                <bdi>{{ $pickup->tracking_number }}</bdi>
                            @endif
                        </dd></div>
                    @else
                        <div><dt>{{ __('pickups.driver') }}</dt><dd>{{ $pickup->courier?->name ?? '—' }}</dd></div>
                    @endif
                    @if($pickup->assigned_at)
                        <div><dt>{{ __('pickups.assigned_at') }}</dt><dd>{{ $pickup->assigned_at->timezone($zone)->translatedFormat('d M Y · H:i T') }}</dd></div>
                    @endif
                </dl>
                @if($manage && in_array($pickup->status, ['unassigned', 'assigned', 'accepted', 'exception'], true))
                    @php($assignee = old('assignee', $pickup->shipping_company_id ? 'carrier' : 'courier'))
                    <form class="pickup-form pickup-assign" method="post" action="{{ route('pickups.assign',$pickup) }}">
                        @csrf @method('PATCH')
                        @unless($pickup->sla_minutes)
                            <label>{{ __('pickups.sla') }}<input type="number" name="sla_minutes" min="1" max="525600" value="{{ old('sla_minutes') }}"></label>
                        @endunless
                        <fieldset class="pickup-assignee">
                            <legend>{{ __('pickups.assign_to') }}</legend>
                            @foreach(['courier' => 'own_courier', 'carrier' => 'carrier'] as $value => $label)
                                <label><input type="radio" name="assignee" value="{{ $value }}" @checked($assignee === $value)><span>{{ __('pickups.'.$label) }}</span></label>
                            @endforeach
                        </fieldset>
                        <fieldset class="pickup-assign-fields" data-assignee="courier" @disabled($assignee !== 'courier') @if($assignee !== 'courier') hidden @endif>
                            @if($couriers->isEmpty())
                                <p class="pickup-notes">{{ __('pickups.no_couriers') }}</p>
                            @else
                                <label>{{ __('pickups.select') }}
                                    <select name="courier_id" required>
                                        <option value="">—</option>
                                        @foreach($couriers as $courier)
                                            <option value="{{ $courier->id }}" @selected((int) old('courier_id', $pickup->courier_id) === $courier->id)>{{ $courier->name }} · #{{ $courier->id }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                @error('courier_id')<small class="text-danger">{{ $message }}</small>@enderror
                            @endif
                        </fieldset>
                        <fieldset class="pickup-assign-fields" data-assignee="carrier" @disabled($assignee !== 'carrier') @if($assignee !== 'carrier') hidden @endif>
                            @if($companies->isEmpty())
                                <p class="pickup-notes">{{ __('pickups.no_carriers') }}</p>
                            @else
                                <label>{{ __('pickups.select_carrier') }}
                                    <select name="shipping_company_id" required>
                                        <option value="">—</option>
                                        @foreach($companies as $company)
                                            <option value="{{ $company->id }}" @selected((int) old('shipping_company_id', $pickup->shipping_company_id) === $company->id)>{{ $company->name() }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                @error('shipping_company_id')<small class="text-danger">{{ $message }}</small>@enderror
                                <label>{{ __('pickups.tracking_number') }}
                                    <input name="tracking_number" maxlength="80" dir="ltr" required value="{{ old('tracking_number', $pickup->tracking_number) }}">
                                </label>
                                @error('tracking_number')<small class="text-danger">{{ $message }}</small>@enderror
                                <label>{{ __('pickups.tracking_link') }}
                                    <input type="url" name="tracking_url" maxlength="500" dir="ltr" placeholder="https://" value="{{ old('tracking_url', $pickup->tracking_url) }}">
                                    <small class="pickup-hint">{{ __('pickups.tracking_link_hint') }}</small>
                                </label>
                                @error('tracking_url')<small class="text-danger">{{ $message }}</small>@enderror
                            @endif
                            @can('admin.view')
                                <a class="text-link" href="{{ route('admin.settings.shipping-companies.index') }}">{{ __('pickups.manage_carriers') }}</a>
                            @endcan
                        </fieldset>
                        <button class="btn btn-primary" data-assign-submit @disabled($assignee === 'courier' ? $couriers->isEmpty() : $companies->isEmpty())>{{ __('pickups.save_assignment') }}</button>
                    </form>
                @endif
                @if($manage && $pickup->isDelivery() && $pickup->shipping_company_id && in_array($pickup->status, ['assigned', 'accepted', 'picked_up'], true))
                    {{-- A shipping company has no app login: delivery staff record its hand-over and proof of delivery. --}}
                    @php($step = $pickup->status === 'picked_up' ? 'delivered' : 'picked_up')
                    <form class="pickup-form" method="post" action="{{ route('admin.outbound.deliveries.carrier', [$pickup->id, $step]) }}" enctype="multipart/form-data">
                        @csrf
                        <h3>{{ __('fulfilment.carrier.'.$step) }}</h3>
                        @if($step === 'delivered')
                            <label>{{ __('fulfilment.receiver_name') }}<input name="receiver_name" maxlength="120" required value="{{ old('receiver_name') }}"></label>
                        @endif
                        <label class="pickup-camera"><span><x-icon name="camera"/>{{ $step === 'delivered' ? __('fulfilment.pod_photo') : __('fulfilment.photo_optional') }}</span>
                            <input type="file" name="photo" accept="image/*" capture="environment" @required($step === 'delivered')></label>
                        @foreach($errors->getBag('carrier')->all() as $message)<small class="text-danger">{{ $message }}</small>@endforeach
                        <button class="btn btn-primary">{{ __('fulfilment.carrier.'.$step) }}</button>
                    </form>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => document.querySelectorAll('.pickup-assign').forEach(form => {
    const empty = {courier: {{ $couriers->isEmpty() ? 'true' : 'false' }}, carrier: {{ $companies->isEmpty() ? 'true' : 'false' }}};
    const sync = () => {
        const value = form.querySelector('[name=assignee]:checked')?.value;
        form.querySelectorAll('[data-assignee]').forEach(set => { set.hidden = set.disabled = set.dataset.assignee !== value; });
        form.querySelector('[data-assign-submit]').disabled = !value || empty[value];
    };
    form.addEventListener('change', event => event.target.name === 'assignee' && sync());
}));
</script>
@endpush
