{{-- The invoice PDF, in the reader's language only. White cards on a light page. Written for mPDF, which has no flex or grid:
     only blocks can have round corners, so every card is a div. The three small cards are placed by position under the header card. --}}
@php
    $ar = app()->isLocale('ar');
    [$start, $end] = $ar ? ['right', 'left'] : ['left', 'right'];
    $details = $invoice->details;
    $qr = $invoice->qr($seller);
    $type = $invoice->isRecharge() ? 'payments.invoice_receipt' : ($invoice->vat && ! empty($seller['vat_number']) ? 'payments.invoice_tax' : 'payments.invoice');
    $local = fn (string $key) => $seller[$key.($ar ? '_ar' : '_en')] ?? $seller[$key.($ar ? '_en' : '_ar')] ?? null;
    $svg = fn (string $box, string $body) => 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="'.$box.'">'.$body.'</svg>');
    $riyal = 'data:image/svg+xml;base64,'.base64_encode(preg_replace(['/<\?xml.*?\?>|<defs>.*?<\/defs>/s', '/class="cls-1"/'], ['', 'fill="#1d2126"'], file_get_contents(public_path('images/saudi-riyal.svg'))));
    $money = fn (int $halalas, string $size = '2.7mm', string $sign = '') => new \Illuminate\Support\HtmlString(
        '<span dir="ltr">'.$sign.'<img src="'.$riyal.'" alt="SAR" style="height:'.$size.'">&nbsp;'.number_format($halalas / 100, 2).'</span>');
    $percent = $invoice->vat ? (int) round($invoice->vat / ($invoice->amount - $invoice->vat) * 100) : 0;
    $tick = $svg('0 0 16 16', '<circle cx="8" cy="8" r="8" fill="#dcf3e6"/><path d="M4.6 8.3l2.3 2.2 4.5-4.8" fill="none" stroke="#2fa36f" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>');
    $rows = $invoice->vat ? ($invoice->discount() ? 4 : 3) : 0;
    $height = $qr ? 65 : ($rows ? 56 : 36);
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __($type) }} {{ $invoice->number() }}</title>
    <style>
        @page{background-color:#f3f5f6}
        body{font-family:plex;font-size:10pt;line-height:1.5;color:#1d2126}
        table{width:100%;border-collapse:collapse}
        td{padding:0;text-align:{{ $start }};vertical-align:top;line-height:1.55}
        .end{text-align:{{ $end }}}
        .card{background-color:#ffffff;border-radius:5mm;padding:7mm;margin-bottom:4mm}
        .label{font-size:8.5pt;color:#757d85}
        .grey{color:#545c64}
        .fact{position:absolute;top:45.3mm;width:46.6mm;height:12.5mm;padding:4.5mm 7mm;background-color:#ffffff;border-radius:5mm}
        .value{font-size:11.5pt;font-weight:bold}
        .name{font-size:12.5pt;font-weight:bold}
        .center{text-align:center}
        .items .label{padding-bottom:3mm;border-bottom:0.25mm solid #e3e7ea}
        .item td{padding-top:5mm;font-size:11pt;vertical-align:middle}
        .code{float:{{ $start }};width:55mm;height:{{ $height - 14 }}mm;padding:7mm;background-color:#ffffff;border-radius:5mm}
        .sums{float:{{ $end }};width:99mm;height:{{ $height - 14 }}mm;padding:7mm 9mm;background-color:#e4f6ec;border-radius:5mm}
        .sums td{padding:1.3mm 0}
        .foot{font-size:8pt;color:#757d85}
    </style>
</head>
<body>
    <htmlpagefooter name="foot">
        <table class="foot"><tr>
            <td style="width:75%;padding:0 7mm">{{ __('payments.invoice_generated') }}</td>
            <td class="end" style="padding:0 7mm">{{ $invoice->number() }} &nbsp;·&nbsp; <span dir="ltr">{PAGENO} / {nbpg}</span></td>
        </tr></table>
    </htmlpagefooter>
    <sethtmlpagefooter name="foot" value="on"/>

    <div class="card" style="height:16mm"><table><tr>
        <td style="width:40%"><img src="{{ public_path('images/invoice-logo.png') }}" alt="{{ config('app.name') }}" style="height:16mm"></td>
        <td class="end" style="vertical-align:middle"><span style="font-size:21pt;font-weight:bold">{{ __($type) }}</span><br><span style="font-size:11pt;color:#757d85">{{ $invoice->number() }}</span></td>
    </tr></table></div>

    <div class="fact" style="{{ $start }}:10mm"><span class="label">{{ __('payments.invoice_date') }}</span><br><span class="value">{{ $invoice->issued_at->translatedFormat('d M Y') }}</span></div>
    <div class="fact" style="{{ $start }}:74.7mm"><span class="label">{{ __('payments.invoice_paid_with') }}</span><br><span class="value">{{ __('payments.invoice_method.'.$details['option']) }}</span></div>
    <div class="fact" style="{{ $start }}:139.4mm"><table><tr>
        <td><span class="label">{{ __('payments.invoice_status') }}</span><br><span class="value">{{ __('payments.invoice_paid') }}</span></td>
        <td class="end" style="width:9mm;padding-top:1.5mm"><img src="{{ $tick }}" alt="" style="width:8mm"></td>
    </tr></table></div>
    <div style="height:25.1mm"></div>

    <div class="card"><table><tr>
        <td style="width:50%;padding-{{ $end }}:6mm">
            <span class="label">{{ __('payments.invoice_from') }}</span><br>
            <span class="name">{{ $local('legal_name') ?? config('app.name') }}</span><br>
            <span class="grey">
                @if($address = $local('address')){!! nl2br(e($address)) !!}<br>@endif
                @if(! empty($seller['vat_number'])){{ __('payments.invoice_vat_number') }}: {{ $seller['vat_number'] }}<br>@endif
                @if(! empty($seller['cr_number'])){{ __('payments.invoice_cr_number') }}: {{ $seller['cr_number'] }}<br>@endif
                @if(! empty($seller['email'])){{ $seller['email'] }}<br>@endif
                @if(! empty($seller['phone']))<span dir="ltr">{{ $seller['phone'] }}</span>@endif
            </span>
        </td>
        <td style="padding-{{ $start }}:7mm;border-{{ $start }}:0.25mm solid #e3e7ea">
            <span class="label">{{ __('payments.invoice_to') }}</span><br>
            <span class="name">{{ $details['company'] }}</span><br>
            <span class="grey">{{ $details['name'] }}<br>{{ $details['email'] }}</span>
        </td>
    </tr></table></div>

    <div class="card"><table class="items">
        <tr>
            <td class="label">{{ __('payments.invoice_item') }}</td>
            @if($invoice->vat)
                <td class="label center" style="width:26mm">{{ __('payments.invoice_quantity') }}</td>
                <td class="label end" style="width:38mm">{{ __('payments.invoice_unit_price') }}</td>
            @endif
            <td class="label end" style="width:42mm">{{ __($invoice->vat ? 'payments.invoice_before_vat' : 'payments.amount') }}</td>
        </tr>
        <tr class="item">
            <td style="font-size:13pt;font-weight:bold">{{ $invoice->title() }}</td>
            @if($invoice->vat)
                <td class="center">1</td>
                <td class="end">{{ $money($invoice->subtotal()) }}</td>
            @endif
            <td class="end" style="font-weight:bold">{{ $money($invoice->subtotal()) }}</td>
        </tr>
    </table></div>

    <div class="code">
        @if($qr)<div style="text-align:center"><barcode code="{{ $qr }}" type="QR" error="M" size="1.4" disableborder="1"/></div><div style="height:2mm"></div>@endif
        <span class="label">{{ __('payments.invoice_reference') }}</span><br>
        <span style="font-size:7pt">{{ $details['reference'] }}</span>
        @if($invoice->isRecharge())<br><span style="font-size:7.5pt;color:#757d85">{{ __('payments.invoice_recharge_note') }}</span>@endif
    </div>
    <div class="sums">
        <div style="height:{{ max(0, ($height - 14 - $rows * 8 - 15) / 2) }}mm"></div>
        <table>
            @if($invoice->vat)
                <tr><td style="width:55%" class="grey">{{ __('payments.subtotal') }}</td><td class="end">{{ $money($invoice->subtotal()) }}</td></tr>
                <tr><td class="grey">{{ __('payments.discount') }}@if($details['discount_code'] ?? null) ({{ $details['discount_code'] }})@endif</td><td class="end">{{ $money($invoice->discount(), '2.7mm', $invoice->discount() ? '− ' : '') }}</td></tr>
                @if($invoice->discount())<tr><td class="grey">{{ __('payments.invoice_taxable') }}</td><td class="end">{{ $money($invoice->amount - $invoice->vat) }}</td></tr>@endif
                <tr><td class="grey" style="padding-bottom:3mm">{{ __('payments.invoice_vat', ['percent' => $percent]) }}</td><td class="end">{{ $money($invoice->vat) }}</td></tr>
            @endif
        </table>
        <table @if($rows) style="border-top:0.3mm solid #b5dfc7" @endif><tr>
            <td style="width:42%;padding-top:4.5mm;font-size:13pt;font-weight:bold">{{ __('payments.invoice_total') }}</td>
            <td class="end" style="padding-top:2.5mm;font-size:20pt;font-weight:bold">{{ $money($invoice->amount, '5.2mm') }}</td>
        </tr></table>
    </div>
</body>
</html>
