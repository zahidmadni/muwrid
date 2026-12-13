{{-- Proforma invoice (PI-) or delivery note (DN-): print-friendly, in the current locale; Print saves as PDF. --}}
@php($ar = app()->isLocale('ar'))
@php($zone = config('procurement.timezone'))
@php($proforma = $type === 'proforma')
@php($address = $settings['address_'.app()->getLocale()] ?? $settings['address_en'] ?? null)
@php($money = fn (int $cents) => number_format($cents / 100, 2))
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('fulfilment.doc.'.$type) }} · {{ $number }}</title>
    <style>
        :root{--green:#176b53;--ink:#17231f;--line:#dfe6e1;--mint:#eaf3eb;--muted:#6b7670}
        *{box-sizing:border-box}
        body{max-width:52rem;margin:2rem auto;padding:0 1.25rem;font:14px/1.5 system-ui,"Segoe UI",Tahoma,sans-serif;color:var(--ink)}
        header{display:flex;justify-content:space-between;gap:1.5rem;align-items:flex-start;border-bottom:3px solid var(--green);padding-bottom:1rem}
        h1{margin:0;font-size:1.5rem;color:var(--green)}
        .brand strong{font-size:1.2rem}.muted{color:var(--muted)}
        .meta{display:grid;grid-template-columns:repeat(auto-fit,minmax(11rem,1fr));gap:.75rem;margin:1.25rem 0;padding:1rem;border:1px solid var(--line);border-radius:10px;background:var(--mint)}
        .meta dt{font-size:12px;color:var(--muted)}.meta dd{margin:0;font-weight:600}
        table{width:100%;border-collapse:collapse;margin-top:1rem}th,td{text-align:start;padding:.55rem .6rem;border-bottom:1px solid var(--line)}
        th{font-size:12px;text-transform:uppercase;letter-spacing:.03em;color:var(--muted)}td.num,th.num{text-align:end}
        .totals{margin-inline-start:auto;width:min(100%,20rem);margin-top:1rem}.totals div{display:flex;justify-content:space-between;padding:.3rem 0}
        .totals .grand{border-top:2px solid var(--ink);font-weight:700;font-size:1.05rem}
        .sign{display:grid;grid-template-columns:1fr 1fr;gap:2rem;margin-top:3rem}.sign div{border-top:1px solid var(--ink);padding-top:.4rem}
        .actions{display:flex;gap:.5rem;justify-content:flex-end;margin-bottom:1rem}
        button{padding:.55rem 1rem;border:0;border-radius:8px;background:var(--green);color:#fff;font:inherit;font-weight:600;cursor:pointer}
        .note{white-space:pre-wrap}
        @media print{.actions{display:none}body{margin:0;max-width:none}.meta{background:none}}
    </style>
</head>
<body>
    <div class="actions"><button type="button" onclick="window.print()">{{ __('fulfilment.doc.print') }}</button></div>
    <header>
        <div class="brand">
            <strong>{{ $ar ? 'موارد' : 'MUWRID' }}</strong>
            @if($address)<div class="muted note">{{ $address }}</div>@endif
            <div class="muted">
                @if(! empty($settings['phone']))<bdi>{{ $settings['phone'] }}</bdi>@endif
                @if(! empty($settings['email'])) · <bdi>{{ $settings['email'] }}</bdi>@endif
            </div>
            @if(! empty($settings['vat_number']))<div>{{ __('fulfilment.doc.vat_number') }}: <bdi>{{ $settings['vat_number'] }}</bdi></div>@endif
        </div>
        <div>
            <h1>{{ __('fulfilment.doc.'.$type) }}</h1>
            <div><bdi>{{ $number }}</bdi></div>
            <div class="muted">{{ now()->timezone($zone)->translatedFormat('d M Y') }}</div>
        </div>
    </header>
    <dl class="meta">
        <div><dt>{{ __('dashboard.order') }}</dt><dd><bdi>{{ $order->number }}</bdi></dd></div>
        <div><dt>{{ __('fulfilment.doc.customer') }}</dt><dd>{{ $order->company?->name ?? '—' }}</dd></div>
        <div><dt>{{ __('fulfilment.doc.contact') }}</dt><dd>{{ $order->user?->name ?? '—' }} @if($order->user?->mobile)· <bdi>{{ $order->user->mobile }}</bdi>@endif</dd></div>
        <div><dt>{{ __('fulfilment.doc.order_date') }}</dt><dd>{{ $order->created_at?->timezone($zone)->translatedFormat('d M Y') }}</dd></div>
        @if($order->department)<div><dt>{{ __('fulfilment.doc.department') }}</dt><dd>{{ $order->department }}</dd></div>@endif
        @if(! $proforma && $order->packing)
            <div><dt>{{ __('fulfilment.cartons') }}</dt><dd>{{ $order->packing->cartons }}@if($order->packing->weight_kg !== null) · {{ rtrim(rtrim((string) $order->packing->weight_kg, '0'), '.') }} kg @endif</dd></div>
        @endif
    </dl>
    @if($order->delivery_address)
        <p><strong>{{ __('fulfilment.doc.deliver_to') }}</strong><br><span class="note">{{ $order->delivery_address }}</span></p>
    @endif
    <table>
        <thead><tr>
            <th>#</th><th>{{ __('dashboard.product') }}</th><th>{{ __('fulfilment.doc.sku') }}</th><th class="num">{{ __('dashboard.quantity') }}</th>
            @if($proforma)<th class="num">{{ __('dashboard.unit_price') }}</th><th class="num">{{ __('dashboard.total') }}</th>@endif
        </tr></thead>
        <tbody>
        @foreach($order->items as $item)
            <tr>
                <td>{{ $loop->iteration }}</td><td>{{ $item->name }}</td><td><bdi>{{ $item->product?->sku ?? '—' }}</bdi></td><td class="num">{{ $item->quantity }}</td>
                @if($proforma)<td class="num">{{ $money((int) $item->price) }}</td><td class="num">{{ $money((int) $item->lineTotal()) }}</td>@endif
            </tr>
        @endforeach
        </tbody>
    </table>
    @if($proforma)
        <div class="totals">
            <div><span>{{ __('dashboard.subtotal') }}</span><span>{{ $money((int) $order->subtotal) }} {{ __('SAR') }}</span></div>
            <div><span>{{ __('dashboard.vat_15') }}</span><span>{{ $money((int) $order->tax) }} {{ __('SAR') }}</span></div>
            <div class="grand"><span>{{ __('dashboard.order_total') }}</span><span>{{ $money((int) $order->total) }} {{ __('SAR') }}</span></div>
        </div>
        <p class="muted">{{ __('fulfilment.doc.proforma_note') }}</p>
    @else
        <div class="sign">
            <div>{{ __('fulfilment.doc.delivered_by') }}</div>
            <div>{{ __('fulfilment.doc.received_by') }}</div>
        </div>
    @endif
    @if(request()->boolean('dialog'))<script>window.addEventListener('load', () => window.print());</script>@endif
</body>
</html>
