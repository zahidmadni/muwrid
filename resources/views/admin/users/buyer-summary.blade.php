@php
    $company = $member->company;
    $plan = \App\Models\PricingPlan::packages()[$company->plan]['name'] ?? $company->plan;
    $role = $member->assignedRoles->firstWhere('company_id', $company->id);
    $hasManualAccess = $company->access_granted_until?->isFuture() && !$company->is_suspended;
    $scopedStatus = match (true) {
        $hasManualAccess => null,
        $company->is_suspended, $company->hasAccess() => __($company->statusLabel()),
        $company->subscription_ends_at?->isPast() => __('buyers.subscription_expired'),
        !$company->stripe_subscription_id && $company->trial_ends_at?->isPast() => __('buyers.trial_ended'),
        default => __('buyers.no_subscription'),
    };
    $accessEnds = $hasManualAccess
        ? [__($company->access_granted_until->isPast() ? 'buyers.access_expired_at' : 'buyers.access_ends'), $company->access_granted_until]
        : ($company->subscription_ends_at
            ? [__($company->subscription_ends_at->isPast() ? 'buyers.period_expired_at' : 'buyers.period_ends'), $company->subscription_ends_at]
            : ($company->onTrial() ? [__('buyers.trial_ends'), $company->trial_ends_at] : null));
@endphp

<header class="buyer-dossier">
    <section class="buyer-account-grid" aria-label="{{ __('buyers.contact_details') }}">
        <section class="buyer-contact-card" aria-label="{{ __('buyers.contact_details') }}">
            <div class="buyer-contact-topline">
                <div class="buyer-contact-identity" data-customer-live="identity">
                    <span class="buyer-mark" aria-hidden="true"><x-user-avatar :user="$member"/></span>
                    <span class="buyer-name">
                        <strong>{{ $member->name }}</strong>
                        <small>{{ __('buyers.member_since', ['date' => $member->created_at?->translatedFormat('F Y') ?? '—']) }}</small>
                    </span>
                </div>
                @if($canManage)
                    <button type="button" class="buyer-manage-button" data-dialog-open="customer-manage" aria-label="{{ __('buyer-directory.manage') }}" title="{{ __('buyer-directory.manage') }}"><x-icon name="pencil" size="22"/></button>
                @endif
            </div>
            <div class="buyer-contact-bottomline" data-customer-live="contact">
                <div class="buyer-contact-primary">
                    <a class="buyer-contact-email" href="mailto:{{ $member->email }}" title="{{ $member->email }}"><x-icon name="mail" size="18"/><bdi>{{ $member->email }}</bdi></a>
                    <span class="buyer-contact-compact buyer-contact-address" title="{{ $member->address ?: __('buyers.no_address') }}"><x-icon name="pin" size="19"/>{{ $member->address ?: __('buyers.no_address') }}</span>
                </div>
                <span class="buyer-contact-compact buyer-contact-mobile"><x-icon name="phone" size="19"/>@if($member->mobile)<a href="tel:{{ $member->mobile }}" dir="ltr">{{ $member->mobile }}</a>@else{{ __('buyers.no_mobile') }}@endif</span>
            </div>
        </section>
        <article class="buyer-financial-card buyer-wallet-panel" aria-label="{{ __('buyers.wallet_balance') }}">
            <span class="buyer-financial-icon"><x-icon name="wallet" size="20"/></span>
            <h2>{{ __('buyers.wallet_balance') }}</h2>
            <x-riyal-amount class="buyer-finance-amount" :amount="0" :decimals="2"/>
            <small>{{ __('buyers.wallet_definition') }}</small>
        </article>
        <article class="buyer-financial-card buyer-credit-panel" aria-label="{{ __('buyers.outstanding_credit') }}">
            <span class="buyer-financial-icon"><x-icon name="card" size="20"/></span>
            <h2>{{ __('buyers.outstanding_credit') }}</h2>
            <x-riyal-amount class="buyer-finance-amount" :amount="0" :decimals="2"/>
            <small title="{{ __('buyers.credit_definition') }}">{{ __('buyers.credit_definition') }}</small>
        </article>
        <section id="buyer-plan" class="buyer-membership-panel" aria-labelledby="buyer-plan-title">
            <div class="buyer-membership-top">
                <div class="buyer-membership-heading">
                    <span class="buyer-plan-icon"><x-icon name="layers" size="22"/></span>
                    <div><p>{{ __('buyers.current_membership') }}</p><h2 id="buyer-plan-title">{{ $plan ? __('buyers.plan_name', ['plan' => __($plan)]) : '—' }}</h2></div>
                </div>
                <div class="buyer-membership-expiry"><span>{{ $accessEnds[0] ?? __('buyers.expiration_date') }}</span><strong>@if($accessEnds)<time datetime="{{ $accessEnds[1]->toDateString() }}">{{ $accessEnds[1]->translatedFormat('d M Y') }}</time>@else — @endif</strong></div>
            </div>
            <div class="buyer-membership-bottom">
                <div class="buyer-plan-actions">
                    @if($subscriptionHistory !== null)
                        <button type="button" class="btn btn-light btn-small" data-dialog-open="buyer-subscription-history">
                            <x-icon name="clock" size="16"/> {{ __('subscriptions.history_button') }}
                        </button>
                        <dialog id="buyer-subscription-history" class="subscription-action-dialog" aria-labelledby="buyer-subscription-history-title">
                            <header>
                                <div class="subscription-dialog-heading">
                                    <span class="subscription-dialog-icon"><x-icon name="clock" size="21"/></span>
                                    <div>
                                        <h2 id="buyer-subscription-history-title">{{ __('buyers.subscription_history') }}</h2>
                                        <p>{{ __('subscriptions.latest_three') }}</p>
                                    </div>
                                </div>
                                <button type="button" class="icon-button" data-dialog-close aria-label="{{ __('Dismiss') }}"><x-icon name="close" size="18"/></button>
                            </header>
                            @include('admin.subscriptions.history', ['showHistoryHeading' => false])
                            <div class="subscription-dialog-footer subscription-dialog-edit-actions">
                                <a class="btn btn-primary" href="{{ route('admin.subscriptions.history', ['company' => $company, 'buyer' => $member->id]) }}">{{ __('subscriptions.see_all') }}</a>
                            </div>
                        </dialog>
                    @endif
                    @include('admin.subscriptions.actions', ['manageActionLabel' => __('buyers.manage_plan')])
                </div>
            </div>
        </section>
    </section>
    @unless($member->is_active && $company->hasAccess())
        <p class="buyer-attention">
            <x-icon name="help" size="17"/>
            {{ !$member->is_active ? __('buyers.inactive_notice') : __('buyers.access_notice') }}
        </p>
    @endunless
</header>

@include('admin.users.buyer-purchases')

<div class="buyer-workspace">
    <section class="buyer-surface buyer-orders" id="buyer-orders" data-buyer-orders
        data-loading="{{ __('buyers.loading_orders') }}" data-failure="{{ __('buyers.order_load_failed') }}" data-retry="{{ __('buyers.retry') }}">
        <header class="buyer-surface-header">
            <div>
                <h2 tabindex="-1">{{ __('buyers.order_history') }}</h2>
                <p>{{ __('buyers.order_history_hint') }}</p>
            </div>
            <span class="buyer-symbol"><x-icon name="bag" size="19"/></span>
        </header>
        <div data-order-status></div>
        @include('admin.users.buyer-orders')
    </section>

    <aside class="buyer-rail">
        <section class="buyer-surface buyer-list" id="buyer-my-list">
            <header class="buyer-surface-header">
                <h2><a href="{{ route('admin.buyers.my-list', $member->id) }}">{{ __('my-list.title') }}</a></h2>
                <span class="buyer-list-count"><x-localized-number :value="$myList['total']"/></span>
            </header>
            @forelse($myList['products'] as $product)
                <div class="buyer-list-entry">
                    <span class="buyer-product-art">
                        @if($image = $product->catalogueThumbnailUrl())
                            <img src="{{ $image }}" alt="" loading="lazy" decoding="async">
                        @else
                            <x-product-art :type="$product->illustration"/>
                        @endif
                    </span>
                    <span class="buyer-list-name"><strong><bdi>{{ $product->catalogText('name') }}</bdi></strong><small><bdi>{{ $product->sku }}</bdi></small></span>
                    <x-riyal-amount :amount="$product->price / 100" :decimals="2"/>
                </div>
            @empty
                <p class="buyer-rfq-empty">{{ __('buyer-prices.empty') }}</p>
            @endforelse
        </section>
        <section class="buyer-surface buyer-rfqs" id="buyer-rfqs">
            <header class="buyer-surface-header">
                <div><h2>{{ __('buyers.open_rfqs') }}</h2><p>{{ __('buyers.rfqs_by_email') }}</p></div>
                <span class="buyer-symbol"><x-icon name="file" size="19"/></span>
            </header>
            @forelse($recentRfqs as $rfq)
                <div class="buyer-rfq-entry">
                    <div>
                        <strong><bdi>#{{ $rfq->id }}</bdi></strong>
                        <small>{{ $rfq->created_at ? \Illuminate\Support\Carbon::parse($rfq->created_at)->translatedFormat('d M Y') : '—' }}</small>
                    </div>
                    <span class="pill {{ $rfq->status === 'new' ? 'approved' : 'pending' }}">{{ \App\Support\UiText::status($rfq->status) }}</span>
                </div>
            @empty
                <p class="buyer-rfq-empty">{{ __('buyers.no_open_rfqs') }}</p>
            @endforelse
        </section>
    </aside>
</div>
