@extends('layouts.public')
@section('title', $guide[app()->getLocale()]['label'].' '.__('· Mawrid'))

@section('content')
<main id="main" class="mawrid-hospitality">
    <section class="mawrid-shell mawrid-hospitality-intro" aria-labelledby="industries-heading">
        <div class="mawrid-hospitality-copy">
            <h1 id="industries-heading">{{ $guide[app()->getLocale()]['label'] }}</h1>
            <p>{{ __('Source everyday supplies for hotels, airport lounges, and airline operations.') }}</p>
            <x-industry-contact-link :industry="$industry"/>
        </div>
        <img src="{{ asset('images/mawrid-hospitality-lounge.webp') }}" alt="" width="1500" height="844" fetchpriority="high">
    </section>

    <section class="mawrid-shell mawrid-section mawrid-hospitality-operations" aria-labelledby="hospitality-operations-heading">
        <h2 id="hospitality-operations-heading">{{ __('Supplies for daily operations') }}</h2>
        <p>{{ __('Bring routine purchasing across properties, lounges, and airline offices into one workflow, with your team’s approvals in place.') }}</p>
        <div class="mawrid-hospitality-use-cases" data-buying-guides @if($selectedOperation) data-initial-guide="hospitality-operation-{{ $selectedOperation }}" @endif>
            <div class="mawrid-hospitality-tabs" data-guide-tabs aria-label="{{ __('Hospitality operations') }}" hidden>
                @foreach($operations as $key => $operation)
                    <button type="button" id="hospitality-tab-{{ $key }}" data-guide-tab aria-controls="hospitality-operation-{{ $key }}">
                        <x-icon :name="$operation['icon']" size="20"/> {{ __($operation['label']) }}
                    </button>
                @endforeach
            </div>
            @foreach($operations as $key => $operation)
                <article class="mawrid-hospitality-use-case" id="hospitality-operation-{{ $key }}" data-guide-panel>
                    <img src="{{ asset($operation['image']) }}" alt="" width="635" height="611" loading="lazy" decoding="async">
                    <div class="mawrid-hospitality-use-case-copy">
                        <h3>{{ __($operation['title']) }}</h3>
                        <h4 class="mawrid-hospitality-supplies-label">{{ __('Typical supplies') }}</h4>
                        <ul class="mawrid-hospitality-supplies">
                            @foreach($operation['supplies'] as $item)
                                <li>{{ __($item) }}</li>
                            @endforeach
                        </ul>
                        <div class="mawrid-hospitality-use-case-details">
                            <h4>{{ __('What to prepare') }}</h4>
                            <p>{{ __($operation['prepare']) }}</p>
                            <x-industry-contact-link :industry="$industry" :operation="$key" :operation-label="$operation['label']"/>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    @include('home.sections.purchase-workflow', [
        'workflowHeading' => 'Follow a lounge restock from request to approval',
        'workflowTitle' => 'Lounge restock',
        'workflowOperation' => 'lounge',
        'workflowItems' => ['Coffee and tea supplies' => 12, 'Paper napkins' => 48, 'Disposable cups' => 24],
    ])

    <x-sector-inquiry :industry="$industry" :industry-label="$industryLabel"
        :operations="$operations" :selected-operation="$selectedOperation"/>
</main>
@endsection
