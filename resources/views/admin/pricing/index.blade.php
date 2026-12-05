@extends('layouts.admin')
@section('title', __('dashboard.pricing_management'))
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-pricing-editor.css') }}?v={{ filemtime(public_path('css/admin-pricing-editor.css')) }}">
@endpush

@section('content')
@php($arabic = app()->isLocale('ar'))
<div class="pricing-editor">
    <header class="pricing-editor-toolbar">
        <div class="pricing-editor-intro">
            <h1>{{ __('dashboard.pricing_management') }}</h1>
            <p>{{ __('dashboard.manage_the_plans_and_add_ons_shown_on_the_public_website_subscription_billing_is_managed_separately') }}</p>
        </div>
        <div class="pricing-editor-actions">
            <a href="#pricing-add-ons" class="pricing-editor-preview">
                <x-icon name="box" size="16"/> {{ __('dashboard.optional_add_ons') }}
            </a>
            <a href="{{ route('pricing') }}" class="pricing-editor-preview" target="_blank" rel="noopener">
                <x-icon name="eye" size="16"/> {{ __('dashboard.view_full_pricing') }}
            </a>
            <a href="{{ route('admin.pricing.plans.create') }}" class="btn btn-primary pricing-editor-add">
                <x-icon name="plus" size="16"/> {{ __('dashboard.add_plan') }}
            </a>
        </div>
    </header>

    <dl class="pricing-editor-stats">
        @foreach([
            ['card', __('dashboard.total_plans'), $totalPlans],
            ['check', __('dashboard.active_plans'), $comparisonPlans->count()],
            ['spark', __('dashboard.featured_plans'), $featuredPlans],
        ] as [$icon, $label, $value])
            <div class="pricing-editor-stat">
                <span class="pricing-editor-section-icon"><x-icon :name="$icon" size="19"/></span>
                <div>
                    <dt>{{ $label }}</dt>
                    <dd><x-localized-number :value="$value"/></dd>
                </div>
            </div>
        @endforeach
    </dl>

    <section aria-labelledby="pricing-plans-heading">
        <div class="pricing-editor-catalog-toolbar">
            <div class="pricing-editor-section-title">
                <h2 id="pricing-plans-heading">{{ __('dashboard.pricing_plans') }}</h2>
                <span class="pricing-editor-count"><x-localized-number :value="$plans->total()"/></span>
            </div>
            <form method="GET" action="{{ route('admin.pricing.index') }}" class="pricing-editor-filters" role="search">
                <label class="pricing-editor-search">
                    <x-icon name="search" size="16"/>
                    <input type="search" name="search" value="{{ $search }}" maxlength="100" placeholder="{{ __('dashboard.search_plans') }}" aria-label="{{ __('dashboard.search_plans') }}">
                </label>
                <div class="pricing-editor-status-field">
                    <select name="status" aria-label="{{ __('dashboard.status') }}">
                        <option value="">{{ __('dashboard.all_statuses') }}</option>
                        <option value="active" @selected($status === 'active')>{{ __('dashboard.active') }}</option>
                        <option value="inactive" @selected($status === 'inactive')>{{ __('dashboard.inactive') }}</option>
                    </select>
                </div>
                <div class="pricing-editor-filter-actions">
                    <button class="btn btn-primary pricing-editor-filter-submit" type="submit">{{ __('dashboard.filter') }}</button>
                    @if($search !== '' || $status !== null)
                        <a class="pricing-editor-filter-reset" href="{{ route('admin.pricing.index') }}">{{ __('dashboard.reset') }}</a>
                    @endif
                </div>
            </form>
        </div>
        <div class="pricing-editor-plan-grid">
            @forelse($plans as $plan)
                @php($name = $arabic ? $plan->name_ar : $plan->name_en)
                @php($features = array_column($plan->features ?? [], $arabic ? 1 : 0))
                <article @class(['pricing-editor-plan', 'is-featured' => $plan->featured])>
                    <div class="pricing-editor-plan-top">
                        <span class="pricing-editor-section-icon"><x-icon :name="$plan->featured ? 'spark' : 'card'" size="19"/></span>
                        <div class="pricing-editor-badges">
                            @if($plan->featured)
                                <span class="pricing-editor-featured">{{ __('dashboard.featured_plan') }}</span>
                            @endif
                            <span @class(['pricing-editor-status', 'is-published' => $plan->isActive()])>
                                {{ $plan->isActive() ? __('dashboard.active') : __('dashboard.inactive') }}
                            </span>
                        </div>
                    </div>
                    <h3>{{ $name }}</h3>
                    <p>{{ $arabic ? $plan->audience_ar : $plan->audience_en }}</p>
                    <div class="pricing-editor-plan-price">
                        @if($plan->price_from)<span>{{ __('dashboard.starting_from') }}</span>@endif
                        <x-riyal-amount :amount="$plan->price"/>
                        <span>{{ __('dashboard.annual') }}</span>
                    </div>
                    @if($features)
                        <div class="pricing-editor-benefits">
                            <h4>{{ __('dashboard.features') }}</h4>
                            <ul>
                                @foreach(array_slice($features, 0, 4) as $feature)
                                    <li><x-icon name="check" size="15"/><span>{{ $feature }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <footer>
                        <span><bdi>{{ $plan->code }}</bdi></span>
                        <a class="pricing-editor-edit" href="{{ route('admin.pricing.plans.edit', $plan) }}">
                            {{ __('dashboard.edit') }}<span class="sr-only"> {{ $name }}</span>
                            <x-icon class="pricing-editor-directional" name="chevron" size="15"/>
                        </a>
                    </footer>
                </article>
            @empty
                <p class="pricing-editor-plan-empty">{{ __('dashboard.no_plans_found') }}</p>
            @endforelse
        </div>
        @if($plans->hasPages())
            <div class="pricing-editor-pagination">{{ $plans->links() }}</div>
        @endif
    </section>

    @if($comparisonPlans->isNotEmpty())
        <details class="pricing-editor-section pricing-editor-comparison" open>
            <summary class="pricing-editor-section-header">
                <span class="pricing-editor-section-title">
                    <span class="pricing-editor-section-icon"><x-icon name="chart" size="20"/></span>
                    <strong>{{ __('dashboard.comparison_table') }}</strong>
                </span>
                <x-icon name="chevron" size="16"/>
            </summary>
            <div class="table-wrap" tabindex="0" role="region" aria-label="{{ __('dashboard.comparison_table') }}">
                <table class="pricing-editor-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('dashboard.features') }}</th>
                            @foreach($comparisonPlans as $plan)
                                <th scope="col"><a href="{{ route('admin.pricing.plans.edit', $plan) }}">{{ $arabic ? $plan->name_ar : $plan->name_en }}</a></th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($comparisonRows as [$label, $labelAr, $values])
                            <tr>
                                <th scope="row">{{ $arabic ? $labelAr : $label }}</th>
                                @foreach($values as $value)
                                    <td>
                                        @if(is_int($value))
                                            <x-localized-number :value="$value"/>
                                        @else
                                            {{ $arabic ? (config('pricing.values_ar')[$value] ?? $value) : $value }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @endif

    <section id="pricing-add-ons" class="pricing-editor-section" aria-labelledby="pricing-add-ons-heading">
        <div class="pricing-editor-section-header">
            <div class="pricing-editor-section-title">
                <span class="pricing-editor-section-icon"><x-icon name="box" size="20"/></span>
                <h2 id="pricing-add-ons-heading">{{ __('dashboard.optional_add_ons') }}</h2>
                <span class="pricing-editor-count"><x-localized-number :value="$addOns->total()"/></span>
            </div>
            <a href="{{ route('admin.pricing.add-ons.create') }}" class="btn btn-primary pricing-editor-add">
                <x-icon name="plus" size="16"/>
                {{ __('dashboard.add_add_on') }}
            </a>
        </div>

        <div class="table-wrap pricing-editor-table-wrap">
            <table class="pricing-editor-table" aria-labelledby="pricing-add-ons-heading">
                <thead>
                    <tr>
                        <th scope="col">{{ __('dashboard.name') }}</th>
                        <th scope="col">{{ __('dashboard.price') }}</th>
                        <th scope="col">{{ __('dashboard.status') }}</th>
                        <th scope="col">{{ __('dashboard.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($addOns as $entry)
                        @php($name = app()->isLocale('ar') ? $entry->name_ar : $entry->name_en)
                        <tr>
                            <th scope="row">{{ $name }}</th>
                            <td class="pricing-editor-price">
                                @if($entry->price === null)
                                    <span class="pricing-editor-quote">{{ __('dashboard.custom_quotation') }}</span>
                                @else
                                    <x-riyal-amount :amount="$entry->price"/>
                                @endif
                            </td>
                            <td>
                                <span @class(['pricing-editor-status', 'is-published' => $entry->published])>
                                    {{ $entry->published ? __('dashboard.published') : __('dashboard.disabled') }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('admin.pricing.add-ons.edit', $entry) }}" class="pricing-editor-edit">
                                    {{ __('dashboard.edit') }}<span class="sr-only"> {{ $name }}</span>
                                    <x-icon class="pricing-editor-directional" name="chevron" size="15"/>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="pricing-editor-empty">{{ __('dashboard.no_entries_yet') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($addOns->hasPages())
            <div class="pricing-editor-pagination">{{ $addOns->withQueryString()->links() }}</div>
        @endif
    </section>
</div>
@endsection
