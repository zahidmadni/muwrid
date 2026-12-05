@extends('layouts.public')
@section('title', $industryLabel.' '.__('site.mawrid'))

@section('content')
@php([$imageWidth, $imageHeight] = $industryPage['operationImageSize'] ?? [508, 336])
<main id="main" class="mawrid-hospitality">
    <section class="mawrid-shell mawrid-hospitality-intro" aria-labelledby="industries-heading">
        <div class="mawrid-hospitality-copy">
            <h1 id="industries-heading">{{ $industryLabel }}</h1>
            <p>{{ isset($industryPage['intro']) ? __($industryPage['intro']) : $guide[app()->getLocale()]['title'] }}</p>
            <x-industry-contact-link :industry="$industry"/>
        </div>
        <img src="{{ asset($industryPage['hero']) }}" alt="" width="1536" height="1024" fetchpriority="high">
    </section>

    <section class="mawrid-shell mawrid-section mawrid-hospitality-operations" aria-labelledby="{{ $industry }}-operations-heading">
        <h2 id="{{ $industry }}-operations-heading">{{ __($industryPage['heading']) }}</h2>
        <p>{{ isset($industryPage['description']) ? __($industryPage['description']) : $guide[app()->getLocale()]['description'] }}</p>
        <div class="mawrid-hospitality-use-cases" data-buying-guides @if($selectedOperation) data-initial-guide="{{ $industry }}-operation-{{ $selectedOperation }}" @endif>
            <div class="mawrid-hospitality-tabs" data-guide-tabs aria-label="{{ __('site.purchasing_workflows') }}" hidden>
                @foreach($operations as $key => $operation)
                    <button type="button" id="{{ $industry }}-tab-{{ $key }}" data-guide-tab aria-controls="{{ $industry }}-operation-{{ $key }}">
                        <x-icon :name="$operation['icon']" size="20"/> {{ __($operation['label']) }}
                    </button>
                @endforeach
            </div>
            @foreach($operations as $key => $operation)
                <article class="mawrid-hospitality-use-case" id="{{ $industry }}-operation-{{ $key }}" data-guide-panel>
                    <img src="{{ asset($operation['image']) }}" alt="" width="{{ $imageWidth }}" height="{{ $imageHeight }}" loading="lazy" decoding="async">
                    <div class="mawrid-hospitality-use-case-copy">
                        <h3>{{ __($operation['title']) }}</h3>
                        @isset($operation['description'])
                            <p>{{ __($operation['description']) }}</p>
                        @endisset
                        <h4 class="mawrid-hospitality-supplies-label">{{ __('site.typical_supplies') }}</h4>
                        <ul class="mawrid-hospitality-supplies">
                            @foreach($operation['supplies'] as $item)
                                <li>{{ __($item) }}</li>
                            @endforeach
                        </ul>
                        <div class="mawrid-hospitality-use-case-details">
                            <h4>{{ __('site.before_you_submit') }}</h4>
                            <ol class="mawrid-industry-checklist">
                                @foreach($operation['steps'] as $step)
                                    <li>{{ __($step) }}</li>
                                @endforeach
                            </ol>
                            <x-industry-contact-link :industry="$industry" :operation="$key" :operation-label="$operation['label']"/>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    @include('home.sections.purchase-workflow', [
        'workflowHeading' => $industryPage['workflowHeading'],
        'workflowTitle' => $industryPage['workflowTitle'],
        'workflowOperation' => $industryPage['workflowOperation'],
        'workflowItems' => $industryPage['workflowItems'],
    ])

    <x-sector-inquiry :industry="$industry" :industry-label="$industryLabel" :operations="$operations" :selected-operation="$selectedOperation"
        :hero-image="$industryPage['hero']"/>
</main>
@endsection
