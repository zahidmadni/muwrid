<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('dashboard.order_details') }} · {{ $order->number }}</title>
    <style>
        body{max-width:48rem;margin:2rem auto;padding:0 1rem;font:15px system-ui,sans-serif;color:#17231f}
        table{width:100%;border-collapse:collapse}th,td{text-align:start;padding:.6rem;border-bottom:1px solid #ddd}
        .notes{white-space:pre-wrap}.total{font-weight:700}button{padding:.5rem .9rem}
        @media print{button{display:none}body{margin:0;max-width:none}}
    </style>
</head>
<body>
    <button type="button" onclick="window.print()">{{ __('order-workspace.print') }}</button>
    <h1><bdi>{{ $order->number }}</bdi></h1>
    <p>{{ $order->company?->name }} · {{ $order->user?->name }} · {{ $order->created_at?->timezone(config('app.default_timezone'))->translatedFormat('d M Y, H:i') }}</p>
    <p>{{ __('dashboard.order_status') }} · {{ __('order-workspace.statuses.'.$order->status) }}</p>
    <table>
        <thead><tr><th>{{ __('dashboard.product') }}</th><th>{{ __('dashboard.quantity') }}</th><th>{{ __('dashboard.unit_price') }}</th><th>{{ __('dashboard.total') }}</th></tr></thead>
        <tbody>
            @foreach($order->items as $item)
                <tr><td>{{ $item->name }}</td><td>{{ $item->quantity }}</td><td>{{ number_format($item->price / 100, 2) }}</td><td>{{ number_format($item->lineTotal() / 100, 2) }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <p>{{ __('dashboard.subtotal') }} · {{ number_format($order->subtotal / 100, 2) }} SAR</p>
    <p>{{ __('order-workspace.tax') }} · {{ number_format($order->tax / 100, 2) }} SAR</p>
    <p class="total">{{ __('dashboard.order_total') }} · {{ number_format($order->total / 100, 2) }} SAR</p>
    @if($order->delivery_address)<p class="notes">{{ $order->delivery_address }}</p>@endif
    @if($order->notes)<p class="notes">{{ $order->notes }}</p>@endif
    @if(request()->boolean('dialog'))
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
</body>
</html>
