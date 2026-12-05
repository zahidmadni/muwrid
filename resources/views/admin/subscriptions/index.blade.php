@extends('layouts.admin')
@section('title', __('dashboard.subscriptions'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-subscriptions.css') }}?v={{ filemtime(public_path('css/admin-subscriptions.css')) }}">
@endpush

@section('content')
<div class="subscriptions-page">
    <header class="subscriptions-header">
        <div>
            <h1>{{ __('dashboard.subscriptions') }}</h1>
            <p>{{ __('dashboard.manage_workspace_trials_complimentary_access_suspension_and_billing') }}</p>
        </div>
        <div class="subscriptions-total">
            <span class="subscriptions-header-icon"><x-icon name="card" size="22"/></span>
            <div>
                <strong><x-localized-number :value="$companies->total()"/></strong>

                <span>{{ __('dashboard.company_workspaces') }}</span>
            </div>
        </div>
    </header>

    <section class="subscriptions-directory" aria-labelledby="subscriptions-directory-title">
        <div class="subscriptions-directory-heading">
            <h2 id="subscriptions-directory-title">{{ __('dashboard.company_workspaces') }}</h2>
            <p>{{ __('dashboard.one_subscription_per_company') }}</p>
        </div>

        <form method="GET" class="subscriptions-filters" action="{{ route('admin.subscriptions.index') }}">
            <label>
                {{ __('dashboard.search_subscriptions') }}
                <span class="subscriptions-search">
                    <x-icon name="search" size="18"/>
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('dashboard.search_company_name') }}">
                </span>
            </label>
            <label>
                {{ __('dashboard.plan') }}
                <select name="plan">
                    <option value="">{{ __('dashboard.all_plans') }}</option>
                    @foreach($plans as $key => $plan)
                        <option value="{{ $key }}" @selected(request('plan') === $key)>{{ __($plan['name']) }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                {{ __('dashboard.access') }}
                <select name="suspended">
                    <option value="">{{ __('dashboard.all_access_states') }}</option>
                    <option value="1" @selected(request('suspended') === '1')>{{ __('dashboard.suspended_only') }}</option>
                </select>
            </label>
            <button class="btn btn-primary" type="submit">{{ __('dashboard.filter') }}</button>
        </form>

        <div class="table-wrap subscriptions-table" role="region" tabindex="0" aria-labelledby="subscriptions-directory-title">
            <table>
                <thead>
                    <tr>
                        <th scope="col">{{ __('dashboard.company_7a19949') }}</th>
                        <th scope="col">{{ __('dashboard.users') }}</th>
                        <th scope="col">{{ __('dashboard.plan') }}</th>
                        <th scope="col">{{ __('dashboard.access') }}</th>
                        <th scope="col">{{ __('dashboard.trial_ends') }}</th>
                        <th scope="col">{{ __('dashboard.billing_state') }}</th>
                        <th scope="col">{{ __('dashboard.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($companies as $company)
                        <tr>
                            <th scope="row">
                                <a href="{{ route('admin.subscriptions.edit', $company) }}" class="subscriptions-company">
                                    <span class="subscriptions-company-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr($company->name, 0, 1)) }}</span>
                                    <bdi>{{ $company->name }}</bdi>
                                </a>
                            </th>
                            <td><x-localized-number :value="$company->users_count"/></td>
                            <td><span class="subscriptions-plan">{{ __($plans[$company->plan]['name'] ?? ucfirst($company->plan)) }}</span></td>
                            <td><span @class(['subscriptions-access', 'has-access' => $company->hasAccess()])>{{ __($company->statusLabel()) }}</span></td>
                            <td><time datetime="{{ $company->trial_ends_at->toDateString() }}">{{ $company->trial_ends_at->translatedFormat('d M Y') }}</time></td>
                            <td>{{ __($company->stripe_subscription_id ? \App\Support\UiText::status($company->subscription_status) : 'Not connected') }}</td>
                            <td><a href="{{ route('admin.subscriptions.edit', $company) }}" class="btn btn-light">{{ __('dashboard.manage_bf58d17') }}</a></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty-state subscriptions-empty">
                                    <span class="subscriptions-company-mark"><x-icon name="card" size="22"/></span>
                                    <h3>{{ __('dashboard.no_matching_companies') }}</h3>
                                    <p>{{ __('dashboard.try_another_search_or_add_a_user_with_a_new_company') }}</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($companies->hasPages())
            <div class="subscriptions-pagination">{{ $companies->links() }}</div>
        @endif
    </section>
</div>
@endsection
