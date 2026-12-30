{{-- Invoice for one payment: print-friendly, in the current locale; Print saves as PDF. --}}
@php
    $ar = app()->isLocale('ar');
    $address = $seller['address_'.app()->getLocale()] ?? $seller['address_en'] ?? null;
    $money = fn (int $halalas) => number_format($halalas / 100, 2).' '.__('payments.sar');
    $type = $invoice->isRecharge() ? __('payments.invoice_receipt') : __('payments.invoice');
    $details = $invoice->details;
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $type }} {{ $invoice->number() }}</title>
    <style>
        :root{--green:#176b53;--ink:#17231f;--line:#dfe6e1;--mint:#eaf3eb;--muted:#5f6b65}
        *{box-sizing:border-box}
        body{margin:0;padding:32px 16px;font:14px/1.6 system-ui,"Segoe UI",Tahoma,sans-serif;color:var(--ink);background:#f6f8f6}
        .actions,.sheet{max-width:820px;margin:0 auto}
        .actions{display:flex;justify-content:flex-end;margin-bottom:16px}
        button{padding:10px 18px;border:0;border-radius:8px;background:var(--green);color:#fff;font:inherit;font-weight:600;cursor:pointer}
        .sheet{background:#fff;border:1px solid var(--line);border-radius:12px;padding:40px}
        header{display:flex;justify-content:space-between;flex-wrap:wrap;gap:24px;padding-bottom:24px;border-bottom:1px solid var(--line)}
        header img{display:block;height:52px;width:auto;margin-bottom:10px}
        h1{margin:0 0 4px;font-size:26px;line-height:1.3;color:var(--green)}
        .end{text-align:end}.muted{color:var(--muted)}.note{white-space:pre-wrap}
        .paid{display:inline-block;margin-top:8px;padding:2px 12px;border-radius:99px;background:var(--mint);color:var(--green);font-weight:600;font-size:13px}
        .meta{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;margin:24px 0}
        .meta dt{font-size:12px;color:var(--muted)}.meta dd{margin:0;font-weight:600;overflow-wrap:anywhere}.meta small{display:block;font-weight:400;font-size:13px;color:var(--muted)}
        table{width:100%;border-collapse:collapse}
        th{font-size:12px;color:var(--muted);background:var(--mint)}th,td{text-align:start;padding:12px;border-bottom:1px solid var(--line)}td small{display:block;color:var(--muted)}
        .num{text-align:end;white-space:nowrap}
        .totals{width:min(100%,320px);margin:20px 0 0;margin-inline-start:auto}.totals div{display:flex;justify-content:space-between;gap:16px;padding:6px 12px}
        .totals .grand{margin-top:6px;padding-top:12px;border-top:2px solid var(--green);font-weight:700;font-size:17px}
        footer{margin-top:32px;padding-top:16px;border-top:1px solid var(--line);font-size:12px;color:var(--muted);overflow-wrap:anywhere}
        @media(max-width:600px){.sheet{padding:22px}.end{text-align:start}}
        @media print{.actions{display:none}body{padding:0;background:none}.sheet{max-width:none;border:0;padding:0}*{print-color-adjust:exact;-webkit-print-color-adjust:exact}}
    </style>
</head>
<body>
    <div class="actions"><button type="button" onclick="window.print()">{{ __('payments.invoice_print') }}</button></div>
    <main class="sheet">
        <header>
            <div>
                <img src="{{ asset('logo2.webp') }}" alt="{{ config('app.name') }}">
                @if($address)<div class="muted note">{{ $address }}</div>@endif
                @if(! empty($seller['phone']))<div class="muted"><bdi>{{ $seller['phone'] }}</bdi></div>@endif
                @if(! empty($seller['email']))<div class="muted"><bdi>{{ $seller['email'] }}</bdi></div>@endif
                @if(! empty($seller['vat_number']))<div>{{ __('payments.invoice_vat_number') }}: <bdi>{{ $seller['vat_number'] }}</bdi></div>@endif
            </div>
            <div class="end">
                <h1>{{ $type }}</h1>
                <strong><bdi>{{ $invoice->number() }}</bdi></strong>
                <div class="muted">{{ $invoice->issued_at->translatedFormat('d M Y, H:i') }}</div>
                <span class="paid">{{ __('payments.invoice_paid') }}</span>
            </div>
        </header>
        <dl class="meta">
            <div><dt>{{ __('payments.invoice_to') }}</dt><dd>{{ $details['company'] }}<small>{{ $details['name'] }}</small><small><bdi>{{ $details['email'] }}</bdi></small></dd></div>
            <div><dt>{{ __('payments.invoice_paid_with') }}</dt><dd>{{ __('payments.invoice_method.'.$details['option']) }}</dd></div>
        </dl>
        <table>
            <thead><tr><th>{{ __('payments.invoice_item') }}</th><th class="num">{{ __('payments.amount') }}</th></tr></thead>
            <tbody><tr>
                <td><strong>{{ $invoice->title() }}</strong>@if($period = $invoice->period())<small>{{ $period }}</small>@endif</td>
                <td class="num">{{ $money($invoice->subtotal()) }}</td>
            </tr></tbody>
        </table>
        <div class="totals">
            @if($invoice->vat)
                <div><span>{{ __('payments.subtotal') }}</span><span>{{ $money($invoice->subtotal()) }}</span></div>
                <div><span>{{ __('payments.discount') }}@if($details['discount_code'] ?? null) (<bdi>{{ $details['discount_code'] }}</bdi>)@endif</span><span>@if($invoice->discount())−@endif{{ $money($invoice->discount()) }}</span></div>
                <div><span>{{ __('payments.invoice_vat', ['percent' => (int) round($invoice->vat / ($invoice->amount - $invoice->vat) * 100)]) }}</span><span>{{ $money($invoice->vat) }}</span></div>
            @endif
            <div class="grand"><span>{{ __('payments.invoice_total') }}</span><span>{{ $money($invoice->amount) }}</span></div>
        </div>
        <footer>
            @if($invoice->isRecharge())<div>{{ __('payments.invoice_recharge_note') }}</div>@endif
            {{ __('payments.invoice_reference') }}: <bdi>{{ $details['reference'] }}</bdi>
        </footer>
    </main>
</body>
</html>
