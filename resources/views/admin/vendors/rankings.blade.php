@extends('layouts.admin')
@section('title', __('performance.rankings.title'))
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/vendor-rankings.css') }}?v={{ filemtime(public_path('css/vendor-rankings.css')) }}">
@endpush
@section('content')
@php
    $bag = $errors->getBag('rankingSettings');
    $percent = fn ($value) => $value === null ? '—' : rtrim(rtrim(number_format($value, 1), '0'), '.').'%';
    $locale = app()->getLocale();
@endphp
<div class="vr">
    <header class="vr-head">
        <div>
            <h1>{{ __('performance.rankings.title') }}</h1>
            <p class="muted">{{ __('performance.rankings.subtitle') }}</p>
        </div>
        <div class="vr-tools">
            <nav class="vr-periods" aria-label="{{ __('performance.rankings.period') }}">
                @foreach([30, 90, 0] as $period)
                    <a href="{{ route('admin.vendor-rankings.index', $period ? ['days' => $period] : []) }}" @class(['is-active' => $days === $period])
                       @if($days === $period) aria-current="page" @endif>{{ $period ? __('performance.days', ['n' => $period]) : __('performance.all') }}</a>
                @endforeach
            </nav>
            <button type="button" class="btn btn-light" data-vr-open><x-icon name="adjustments" size="16"/>{{ __('performance.settings') }}</button>
        </div>
    </header>

    <ul class="vr-legend" aria-label="{{ __('performance.rankings.thresholds') }}">
        <li><span class="vr-rating is-excellent">{{ __('performance.rankings.ratings.excellent') }}</span> ≥ {{ $settings['thresholds']['excellent'] }}</li>
        <li><span class="vr-rating is-good">{{ __('performance.rankings.ratings.good') }}</span> ≥ {{ $settings['thresholds']['good'] }}</li>
        <li><span class="vr-rating is-fair">{{ __('performance.rankings.ratings.fair') }}</span> {{ $settings['thresholds']['at_risk'] }}–{{ $settings['thresholds']['good'] }}</li>
        <li><span class="vr-rating is-at_risk">{{ __('performance.rankings.ratings.at_risk') }}</span> &lt; {{ $settings['thresholds']['at_risk'] }}</li>
    </ul>

    <section class="panel table-wrap">
        <table class="vr-table">
            <thead><tr>
                <th>#</th><th>{{ __('performance.rankings.vendor') }}</th><th>{{ __('performance.overall') }}</th><th>{{ __('performance.rankings.trend') }}</th>
                <th>{{ __('performance.rankings.sla') }}</th><th>{{ __('performance.rankings.cancellation') }}</th><th>{{ __('performance.rankings.returns') }}</th>
                <th>{{ __('performance.rankings.availability') }}</th><th>{{ __('performance.orders') }}</th>
            </tr></thead>
            <tbody>
            @forelse($rows as $row)
                @php
                    $vendor = $row['vendor'];
                    $points = collect($row['trend'])->map(fn ($point, $i) => $point['score'] === null ? null : [$i * 18 + 4, 30 - $point['score'] * 0.26])->all();
                    $segments = collect($points)->chunkWhile(fn ($point, $key, $chunk) => $point !== null && $chunk->last() !== null)
                        ->map(fn ($chunk) => $chunk->filter())->filter(fn ($chunk) => $chunk->isNotEmpty());
                    $trendLabel = collect($row['trend'])->map(fn ($point) => $point['month']->locale($locale)->translatedFormat('M').': '.($point['score'] ?? '—'))->implode(', ');
                @endphp
                <tr>
                    <td class="vr-rank">{{ $loop->iteration }}</td>
                    <td><a class="text-link" href="{{ route('admin.vendors.show', [$vendor, 'days' => $days ?: null]) }}#vendor-performance"><bdi>{{ $locale === 'ar' ? $vendor->name_ar : $vendor->name_en }}</bdi></a>
                        @if($vendor->performance_settings)<small class="vr-own" title="{{ __('performance.rankings.own_weights_hint') }}">{{ __('performance.rankings.own_weights') }}</small>@endif</td>
                    <td class="vr-score">
                        @if($row['score'] !== null)
                            <strong>{{ $row['score'] }}</strong>
                        @elseif($row['partial'] !== null)
                            <strong class="is-partial" title="{{ __('performance.rankings.partial_hint', ['coverage' => $row['coverage']]) }}">~{{ $row['partial'] }}</strong>
                        @else — @endif
                        @if($row['rating'])<span class="vr-rating is-{{ $row['rating'] }}">{{ __('performance.rankings.ratings.'.$row['rating']) }}</span>@endif
                    </td>
                    <td>
                        <svg class="vr-spark" viewBox="0 0 98 34" width="98" height="34" role="img" aria-label="{{ __('performance.rankings.trend') }}: {{ $trendLabel }}">
                            <line x1="0" x2="98" y1="{{ 30 - $settings['thresholds']['good'] * 0.26 }}" y2="{{ 30 - $settings['thresholds']['good'] * 0.26 }}" class="vr-spark-goal"/>
                            @foreach($segments as $segment)
                                @if($segment->count() > 1)<polyline points="{{ $segment->map(fn ($p) => round($p[0], 1).','.round($p[1], 1))->implode(' ') }}"/>@endif
                            @endforeach
                            @foreach(array_filter($points) as $point)<circle cx="{{ round($point[0], 1) }}" cy="{{ round($point[1], 1) }}" r="2.2"/>@endforeach
                        </svg>
                    </td>
                    <td>{{ $percent($row['sla']) }}</td>
                    <td>{{ $percent($row['cancellation']) }}</td>
                    <td>{{ $percent($row['returns']) }}</td>
                    <td>{{ $percent($row['availability']) }}</td>
                    <td>{{ $row['count'] }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="muted">{{ __('performance.rankings.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    <p class="vr-foot muted">{{ __('performance.rankings.footnote') }}</p>

    <dialog class="vr-dialog" id="vr-settings" aria-labelledby="vr-settings-title" @if($bag->any()) data-open-on-load @endif>
        <form method="post" action="{{ route('admin.vendor-rankings.settings') }}">
            @csrf @method('PUT')
            <header><h2 id="vr-settings-title">{{ __('performance.rankings.settings_title') }}</h2>
                <button type="button" class="vr-close" data-vr-close aria-label="{{ __('procurement.close_dialog') }}"><x-icon name="close" size="18"/></button></header>
            <p class="muted">{{ __('performance.rankings.settings_hint') }}</p>
            @foreach($bag->all() as $message)<p class="vr-error" role="alert">{{ $message }}</p>@endforeach
            <fieldset><legend>{{ __('performance.weight') }}</legend>
                @foreach(\App\Services\VendorPerformance::WEIGHTS as $key => $default)
                    <label>{{ __('performance.'.$key) }}<span><input type="number" min="0" max="100" required name="weights[{{ $key }}]" value="{{ old('weights.'.$key, $settings['weights'][$key] ?? $default) }}"><em>%</em></span></label>
                @endforeach
            </fieldset>
            <fieldset><legend>{{ __('performance.rankings.targets') }}</legend>
                <label>{{ __('performance.response_hours') }}<span><input type="number" min="1" required name="response_hours" value="{{ old('response_hours', $settings['response_hours']) }}"></span></label>
                <label>{{ __('performance.preparation_hours') }}<span><input type="number" min="1" required name="preparation_hours" value="{{ old('preparation_hours', $settings['preparation_hours']) }}"></span></label>
            </fieldset>
            <fieldset><legend>{{ __('performance.rankings.thresholds') }}</legend>
                @foreach(['excellent', 'good', 'at_risk'] as $key)
                    <label>{{ __('performance.rankings.threshold_'.$key) }}<span><input type="number" min="0" max="100" required name="thresholds[{{ $key }}]" value="{{ old('thresholds.'.$key, $settings['thresholds'][$key]) }}"></span></label>
                @endforeach
            </fieldset>
            <footer><button type="button" class="btn btn-light" data-vr-close>{{ __('procurement.cancel') }}</button>
                <button class="btn btn-primary"><x-icon name="check" size="16"/>{{ __('procurement.save') }}</button></footer>
        </form>
    </dialog>
</div>
<script>
    (() => {
        const dialog = document.getElementById('vr-settings');
        if (!dialog || typeof dialog.showModal !== 'function') return;
        document.querySelector('[data-vr-open]')?.addEventListener('click', () => dialog.showModal());
        dialog.querySelectorAll('[data-vr-close]').forEach((button) => button.addEventListener('click', () => dialog.close()));
        dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
        if (dialog.hasAttribute('data-open-on-load')) dialog.showModal();
    })();
</script>
@endsection
