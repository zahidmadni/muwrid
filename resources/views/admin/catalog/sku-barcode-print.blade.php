<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('sku-barcode.print_preview') }}</title>
    @php
        $thermal = $settings['paper'] === 'thermal';
        $paperWidth = $thermal ? $settings['width'] : 210;
        $paperHeight = $thermal ? $settings['height'] : 297;
        $labelWidth = $settings['width'];
        $labelHeight = $settings['height'];
        $padding = $thermal ? 0 : \App\Support\SkuLabelLayout::PAPER_MARGIN;
        $gap = $thermal ? 0 : \App\Support\SkuLabelLayout::LABEL_GAP;
    @endphp
    <style>
        @page { size: {{ $paperWidth }}mm {{ $paperHeight }}mm; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #edf2ef; color: #121812; font: 15px system-ui, sans-serif; }
        .print-tools { position: sticky; inset-block-start: 0; display: flex; gap: 12px; flex-wrap: wrap; align-items: center; padding: 16px 24px; background: white; border-block-end: 1px solid #dce6e0; }
        .print-tools h1 { font-size: 18px; margin: 0; }
        .print-tools p { margin: 0; color: #4c6155; flex: 1 1 300px; }
        .print-tools button { background: #075c39; color: #fff; border: 0; padding: 9px 14px; border-radius: 7px; font: inherit; cursor: pointer; }
        .sheet { width: {{ $paperWidth }}mm; height: {{ $paperHeight }}mm; padding: {{ $padding }}mm; display: grid; align-content: start; grid-template-columns: repeat({{ $columns }}, {{ $labelWidth }}mm); grid-auto-rows: {{ $labelHeight }}mm; gap: {{ $gap }}mm; margin: 16px auto; background: white; }
        .label { width: {{ $labelWidth }}mm; height: {{ $labelHeight }}mm; padding: {{ $settings['margin'] }}mm; display: flex; flex-direction: column; justify-content: center; align-items: {{ ['start' => 'flex-start', 'center' => 'center', 'end' => 'flex-end'][$settings['alignment']] }}; text-align: {{ $settings['alignment'] }}; color: #000; outline: 1px dashed #d3ddd7; overflow: hidden; }
        .label svg { display: block; flex-shrink: 0; background: #fff; }
        .label-logo { display: block; height: 5mm; max-width: 100%; object-fit: contain; flex: 0 0 5mm; margin-block-end: 1mm; }
        .label-name { font-size: 8pt; line-height: 3.45mm; height: 7mm; flex: 0 0 7mm; overflow: hidden; max-width: 100%; overflow-wrap: anywhere; }
        .label-text { font-size: 7pt; line-height: 4mm; height: 4mm; flex: 0 0 4mm; overflow: hidden; max-width: 100%; }
        @media print {
            body { background: white; }
            .print-tools { display: none; }
            .sheet { margin: 0; break-inside: avoid; break-after: page; }
            .sheet:last-child { break-after: auto; }
            .label { outline: none; }
        }
    </style>
</head>
<body>
    <header class="print-tools">
        <h1>{{ __('sku-barcode.print_preview') }} · {{ $total }}</h1>
        <p>{{ __('sku-barcode.print_instructions') }}</p>
        <button type="button" onclick="window.print()">{{ __('sku-barcode.print') }}</button>
        <button type="button" onclick="window.print()">{{ __('sku-barcode.save_pdf') }}</button>
    </header>
    @foreach($labels->chunk($columns * $rows) as $sheet)
        <section class="sheet">
            @foreach($sheet as $label)
                <div class="label">
                    @if($settings['show_logo'])<img class="label-logo" src="{{ asset('logo2.webp') }}" alt="{{ __('site.mawrid') }}">@endif
                    @if($settings['show_name'])<strong class="label-name">{{ $label['name'] }}</strong>@endif
                    @if($settings['show_sku'])<bdi class="label-text">{{ __('sku-barcode.sku') }} {{ $label['sku'] }}</bdi>@endif
                    @php
                        $barHeight = $settings['barcode_height'] / $label['module'];
                        $path = implode('', array_map(fn (array $bar) => 'M'.$bar[0].' 0h'.$bar[1].'v'.$barHeight.'h-'.$bar[1].'Z', $label['barcode']['bars']));
                    @endphp
                    <svg xmlns="http://www.w3.org/2000/svg" width="{{ $label['barcode']['width'] * $label['module'] }}mm" height="{{ $settings['barcode_height'] }}mm" viewBox="0 0 {{ $label['barcode']['width'] }} {{ $barHeight }}" role="img" aria-label="{{ $label['sku'] }}">
                        <path fill="#000" d="{{ $path }}"/>
                    </svg>
                    @if($settings['show_text'])<bdi class="label-text">{{ $label['sku'] }}</bdi>@endif
                </div>
            @endforeach
        </section>
    @endforeach
</body>
</html>
