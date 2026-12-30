{{-- Invoice for one payment, written for mPDF: tables for the layout, because it has no flex or grid. --}}
@php
    $ar = app()->isLocale('ar');
    [$start, $end] = $ar ? ['right', 'left'] : ['left', 'right'];
    $address = $seller['address_'.app()->getLocale()] ?? $seller['address_en'] ?? null;
    $money = fn (int $halalas) => number_format($halalas / 100, 2).' '.__('payments.sar');
    $type = $invoice->isRecharge() ? __('payments.invoice_receipt') : __('payments.invoice');
    $details = $invoice->details;
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ $type }} {{ $invoice->number() }}</title>
    <style>
        body{font-size:10pt;line-height:1.5;color:#17231f}
        table{width:100%;border-collapse:collapse}
        td,th{padding:0;text-align:{{ $start }};vertical-align:top}
        .end{text-align:{{ $end }}}
        .muted{color:#5f6b65}
        .small{font-size:8.5pt}
        h1{margin:0;font-size:21pt;line-height:1.3;color:#176b53}
        .paid{color:#176b53;font-weight:bold}
        .rule{height:1px;margin:18px 0;border-top:1px solid #dfe6e1}
        .items{margin-top:24px}
        .items th{padding:10px 12px;font-size:8.5pt;font-weight:bold;color:#5f6b65;background-color:#eaf3eb}
        .items td{padding:14px 12px;border-bottom:1px solid #dfe6e1}
        .totals{margin-top:14px}
        .totals td{padding:6px 12px}
        .totals .grand{padding-top:12px;border-top:2px solid #176b53;font-size:13pt;font-weight:bold;color:#176b53}
    </style>
</head>
<body>
    <table><tr>
        <td style="width:58%">
            <img src="{{ public_path('images/invoice-logo.png') }}" alt="{{ config('app.name') }}" style="width:42mm">
            <div class="muted">
                @if($address)<br>{!! nl2br(e($address)) !!}@endif
                @if(! empty($seller['phone']))<br><span dir="ltr">{{ $seller['phone'] }}</span>@endif
                @if(! empty($seller['email']))<br><span dir="ltr">{{ $seller['email'] }}</span>@endif
                @if(! empty($seller['vat_number']))<br>{{ __('payments.invoice_vat_number') }}: {{ $seller['vat_number'] }}@endif
            </div>
        </td>
        <td class="end">
            <h1>{{ $type }}</h1>
            <strong>{{ $invoice->number() }}</strong><br>
            <span class="muted">{{ $invoice->issued_at->translatedFormat('d M Y, H:i') }}</span><br>
            <span class="paid">{{ __('payments.invoice_paid') }}</span>
        </td>
    </tr></table>
    <div class="rule"></div>
    <table><tr>
        <td style="width:58%">
            <span class="muted small">{{ __('payments.invoice_to') }}</span><br>
            <strong>{{ $details['company'] }}</strong><br>
            <span class="muted">{{ $details['name'] }}<br>{{ $details['email'] }}</span>
        </td>
        <td class="end">
            <span class="muted small">{{ __('payments.invoice_paid_with') }}</span><br>
            <strong>{{ __('payments.invoice_method.'.$details['option']) }}</strong>
        </td>
    </tr></table>
    <table class="items">
        <thead><tr><th>{{ __('payments.invoice_item') }}</th><th class="end">{{ __('payments.amount') }}</th></tr></thead>
        <tbody><tr>
            <td><strong>{{ $invoice->title() }}</strong>@if($period = $invoice->period())<br><span class="muted small">{{ $period }}</span>@endif</td>
            <td class="end">{{ $money($invoice->subtotal()) }}</td>
        </tr></tbody>
    </table>
    <table class="totals">
        @if($invoice->vat)
            <tr><td style="width:50%"></td><td>{{ __('payments.subtotal') }}</td><td class="end">{{ $money($invoice->subtotal()) }}</td></tr>
            <tr><td></td><td>{{ __('payments.discount') }}@if($details['discount_code'] ?? null) ({{ $details['discount_code'] }})@endif</td><td class="end">@if($invoice->discount())− @endif{{ $money($invoice->discount()) }}</td></tr>
            <tr><td></td><td>{{ __('payments.invoice_vat', ['percent' => (int) round($invoice->vat / ($invoice->amount - $invoice->vat) * 100)]) }}</td><td class="end">{{ $money($invoice->vat) }}</td></tr>
        @endif
        <tr><td style="width:50%"></td><td class="grand">{{ __('payments.invoice_total') }}</td><td class="grand end">{{ $money($invoice->amount) }}</td></tr>
    </table>
    <div class="rule"></div>
    <div class="muted small">
        @if($invoice->isRecharge()){{ __('payments.invoice_recharge_note') }}<br>@endif
        {{ __('payments.invoice_reference') }}: {{ $details['reference'] }}
    </div>
</body>
</html>
