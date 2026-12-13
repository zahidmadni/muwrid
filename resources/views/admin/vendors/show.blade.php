@extends('layouts.admin')
@section('title', __('vendors.summary'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-buyer.css') }}?v={{ filemtime(public_path('css/admin-buyer.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin-vendors.css') }}?v={{ filemtime(public_path('css/admin-vendors.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/vendor-performance.css') }}?v={{ filemtime(public_path('css/vendor-performance.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/procurement-actions.css') }}?v={{ filemtime(public_path('css/procurement-actions.css')) }}">
@endpush

@section('content')
@php
    $name = app()->isLocale('ar') ? $vendor->name_ar : $vendor->name_en;
    $email = $vendor->business_email ?: $vendor->account?->email;
    $address = $vendor->address ?: collect([$vendor->city, $vendor->country])->filter()->implode(', ');
    $access = $vendor->portal_setup_pending ? 'portal_setup_pending' : ($vendor->account?->is_active ? 'enabled' : 'disabled');
@endphp
<div class="buyer-360 vendor-summary">
    <div class="buyer-360-breadcrumb">
        <a href="{{ route('admin.vendors.index') }}">{{ __('vendors.title') }}</a>
        <span aria-hidden="true">›</span>
        <span>{{ __('vendors.summary') }}</span>
    </div>

    <header class="buyer-dossier">
        <div class="buyer-account-grid">
            <section class="buyer-contact-card" aria-label="{{ __('buyers.contact_details') }}">
                <div class="buyer-contact-topline">
                    <div class="buyer-contact-identity">
                        <span class="buyer-mark" aria-hidden="true"><x-icon name="building" size="21"/></span>
                        <div class="buyer-name">
                            <strong dir="auto">{{ $name }}</strong>
                            <small>{{ __('buyers.member_since', ['date' => $vendor->created_at?->translatedFormat('F Y') ?? '—']) }}</small>
                        </div>
                    </div>
                    @if($email)<a class="buyer-contact-action" href="mailto:{{ $email }}" aria-label="{{ __('vendors.email') }}"><x-icon name="mail" size="20"/></a>@endif
                </div>
                <div class="buyer-contact-bottomline">
                    <div class="buyer-contact-primary">
                        @if($email)<a class="buyer-contact-email" href="mailto:{{ $email }}" title="{{ $email }}"><x-icon name="mail" size="18"/><bdi>{{ $email }}</bdi></a>@endif
                        @if($address)<span class="buyer-contact-compact buyer-contact-address"><x-icon name="pin" size="19"/>{{ $address }}</span>@endif
                    </div>
                    @if($vendor->mobile)<span class="buyer-contact-compact buyer-contact-mobile"><x-icon name="phone" size="19"/><a href="tel:{{ $vendor->mobile }}" dir="ltr">{{ $vendor->mobile }}</a></span>@endif
                </div>
            </section>
            @if($productCounts !== null)
                <article class="buyer-financial-card buyer-wallet-panel">
                    <span class="buyer-financial-icon"><x-icon name="box" size="20"/></span>
                    <h2>{{ __('vendors.catalogue_products') }}</h2>
                    <strong class="buyer-finance-amount"><x-localized-number :value="$productCounts->sum()"/></strong>
                </article>
                <article class="buyer-financial-card buyer-credit-panel">
                    <span class="buyer-financial-icon"><x-icon name="clock" size="20"/></span>
                    <h2>{{ __('vendors.pending_products') }}</h2>
                    <strong class="buyer-finance-amount"><x-localized-number :value="$productCounts->get('pending', 0)"/></strong>
                </article>
            @endif
            <section class="buyer-membership-panel" aria-labelledby="vendor-profile-title">
                <div class="buyer-membership-top">
                    <div class="buyer-membership-heading">
                        <span class="buyer-plan-icon"><x-icon name="layers" size="22"/></span>
                        <div><p>{{ __('vendors.vendor_profile') }}</p><h2 id="vendor-profile-title">{{ __('vendors.status_'.$vendor->status) }}</h2></div>
                    </div>
                </div>
                <div class="buyer-membership-bottom">
                    <p>{{ __('vendors.access') }} · {{ __('vendors.'.$access) }}</p>
                    <p>{{ __('vendors.team_members') }} · <x-localized-number :value="$vendor->members_count"/></p>
                    <div class="buyer-plan-actions"><a class="btn btn-primary btn-small" href="{{ route('admin.vendors.edit', $vendor) }}">{{ __('dashboard.edit') }}</a></div>
                </div>
            </section>
        </div>
    </header>

    @if($products !== null)
        <div class="buyer-workspace" id="vendor-products">
            <section class="buyer-surface">
                <header class="buyer-surface-header">
                    <h2>{{ __('vendors.catalogue_products') }}</h2>
                    <a class="text-link" href="{{ route('admin.products.index', ['vendor_id' => $vendor->id]) }}">{{ __('vendors.view_all') }}</a>
                </header>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>{{ __('product-workflow.product') }}</th><th>{{ __('product-workflow.fields.sku') }}</th><th>{{ __('product-workflow.fields.primary_category_id') }}</th><th>{{ __('product-workflow.status') }}</th></tr></thead>
                        <tbody>
                            @forelse($products as $product)
                                <tr>
                                    <td><a class="text-link" href="{{ route('admin.products.details', $product) }}">{{ $product->catalogText('name') ?: $product->sku }}</a></td>
                                    <td><bdi>{{ $product->sku }}</bdi></td>
                                    <td>{{ $product->primaryCategory?->catalogText('name') ?? '—' }}</td>
                                    <td><span class="pill {{ $product->approval_status }}">{{ __('product-workflow.statuses.'.$product->approval_status) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="4">{{ __('vendors.no_products') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $products->links() }}
            </section>
            <aside class="buyer-surface">
                <header class="buyer-surface-header">
                    <h2>{{ __('vendors.recent_reviews') }}</h2><span class="buyer-symbol"><x-icon name="file" size="19"/></span>
                </header>
                @forelse($recentRequests as $review)
                    <div class="buyer-rfq-entry">
                        <div><strong>{{ $review->product?->catalogText('name') ?: $review->product?->sku }}</strong>
                            <small>{{ ($review->reviewed_at ?? $review->created_at)?->translatedFormat('d M Y') }}</small></div>
                        <span class="pill {{ $review->status }}">{{ __('product-workflow.statuses.'.$review->status) }}</span>
                    </div>
                @empty
                    <p class="buyer-rfq-empty">{{ __('vendors.no_reviews') }}</p>
                @endforelse
            </aside>
        </div>
    @endif

    @include('admin.vendors.performance')
    @include('admin.vendors.history')
</div>
@endsection
