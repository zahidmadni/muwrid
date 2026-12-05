@extends('layouts.admin')
@section('title', __('dashboard.overview'))
@section('content')
<div class="page-heading"><div><h2>{{ __('dashboard.overview') }}</h2><p>{{ __('dashboard.manage_your_catalog_customers_subscriptions_and_purchasing_activity') }}</p></div><a href="{{ route('admin.products.create') }}" class="btn btn-primary"><x-icon name="plus" size="17"/> {{ __('dashboard.add_product') }}</a></div>
<div class="admin-hero"><div><span class="eyebrow light">{{ __('dashboard.mawrid_administration') }}</span><h2>{{ __('dashboard.a_clear_view_of') }}<br>{{ __('dashboard.what_comes_next') }}</h2><p>{{ __('dashboard.value1_orders_awaiting_approval_across_value2_company_workspaces', ['value1' => $pendingCount, 'value2' => $companyCount]) }}</p><a href="{{ route('admin.orders.index',['status'=>'pending']) }}" class="btn btn-white">{{ __('dashboard.review_pending_orders') }} <x-icon name="arrow" size="16"/></a></div><div class="admin-hero-total"><x-icon name="chart" size="32"/><span>{{ __('dashboard.total_order_value') }}</span><x-riyal-amount :amount="$orderValue/100" :decimals="2"/><small>{{ __('dashboard.value1_orders_across_the_platform', ['value1' => number_format($orderCount)]) }}</small></div></div>
<div class="stats-grid">
 @foreach([['building','Company workspaces',$companyCount,'subscriptions','mint'],['users','Registered users',$userCount,'users','blue'],['bag','Active products',$productCount,'products','peach'],['box','Total orders',$orderCount,'orders','purple']] as [$icon,$label,$value,$section,$color])
 <a href="{{ route('admin.'.$section.'.index') }}" class="stat-card"><div class="flex-between"><span class="stat-label">{{ __($label) }}</span><span class="stat-icon {{ $color }}"><x-icon :name="$icon"/></span></div><div class="stat-value">{{ number_format($value) }}</div><span class="stat-caption">{{ __('dashboard.manage_value1', ['value1' => __(ucfirst($section))]) }} <x-icon name="arrow" size="12"/></span></a>
 @endforeach
</div>
<section class="panel"><div class="panel-heading"><div><h3>{{ __('dashboard.latest_orders') }}</h3><p>{{ __('dashboard.purchasing_activity_across_every_company') }}</p></div><a href="{{ route('admin.orders.index') }}" class="text-link">{{ __('dashboard.all_orders') }} <x-icon name="arrow" size="15"/></a></div>@include('admin.orders.table',['orders'=>$recentOrders])</section>
<section class="panel admin-activity"><div class="panel-heading"><div><h3>{{ __('dashboard.administrative_activity') }}</h3><p>{{ __('dashboard.a_record_of_changes_to_your_platform') }}</p></div><x-icon name="shield" size="20"/></div>
 @forelse($activity as $entry)
 <div class="activity-row"><span class="avatar avatar-tiny">{{ $entry->actor?->initials() ?? 'CL' }}</span><div><strong>{{ \App\Support\UiText::activity($entry) }}</strong><p>{{ $entry->actor?->name ?? 'Command line' }} · {{ $entry->created_at->translatedFormat('d M Y, H:i') }}</p>@if(!empty($entry->changes['reason']))<p class="activity-reason">{{ $entry->changes['reason'] }}</p>@endif</div><span class="pill neutral">{{ \App\Support\UiText::action($entry->action) }}</span></div>
 @empty
 <div class="empty-state"><x-icon name="shield" size="28"/><h3>{{ __('dashboard.a_clear_record_from_here_forward') }}</h3><p>{{ __('dashboard.administrative_changes_will_appear_here_as_you_manage_your_platform') }}</p></div>
 @endforelse
</section>
@endsection
