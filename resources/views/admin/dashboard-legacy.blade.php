@extends('layouts.admin')
@section('title', __('Overview'))
@section('content')
<div class="page-heading"><div><span class="eyebrow">{{ __('ONE PLATFORM. THE WHOLE PICTURE.') }}</span><h1>{{ __('Everything, under your control') }}<span class="green">.</span></h1><p>{{ __('Manage your catalog, customers, subscriptions, and purchasing activity.') }}</p></div><a href="{{ route('admin.products.create') }}" class="btn btn-primary"><x-icon name="plus" size="17"/> {{ __('Add product') }}</a></div>
<div class="admin-hero"><div><span class="eyebrow light">{{ __('MAWRID ADMINISTRATION') }}</span><h2>{{ __('A clear view of') }}<br>{{ __('what comes next.') }}</h2><p>{{ __(':value1 orders awaiting approval across :value2 company workspaces.', ['value1' => $pendingCount, 'value2' => $companyCount]) }}</p><a href="{{ route('admin.orders.index',['status'=>'pending']) }}" class="btn btn-white">{{ __('Review pending orders') }} <x-icon name="arrow" size="16"/></a></div><div class="admin-hero-total"><x-icon name="chart" size="32"/><span>{{ __('Total order value') }}</span><strong>{{ __('SAR :value1', ['value1' => number_format($orderValue/100,2)]) }}</strong><small>{{ __(':value1 orders across the platform', ['value1' => number_format($orderCount)]) }}</small></div></div>
<div class="stats-grid">
 @foreach([['building','Company workspaces',$companyCount,'subscriptions','mint'],['users','Registered users',$userCount,'users','blue'],['bag','Active products',$productCount,'products','peach'],['box','Total orders',$orderCount,'orders','purple']] as [$icon,$label,$value,$section,$color])
 <a href="{{ route('admin.'.$section.'.index') }}" class="stat-card"><div class="flex-between"><span class="stat-label">{{ __($label) }}</span><span class="stat-icon {{ $color }}"><x-icon :name="$icon"/></span></div><div class="stat-value">{{ number_format($value) }}</div><span class="stat-caption">{{ __('Manage :value1', ['value1' => __(ucfirst($section))]) }} <x-icon name="arrow" size="12"/></span></a>
 @endforeach
</div>
<section class="panel"><div class="panel-heading"><div><h3>{{ __('Latest orders') }}</h3><p>{{ __('Purchasing activity across every company') }}</p></div><a href="{{ route('admin.orders.index') }}" class="text-link">{{ __('All orders') }} <x-icon name="arrow" size="15"/></a></div>@include('admin.orders.table',['orders'=>$recentOrders])</section>
<section class="panel admin-activity"><div class="panel-heading"><div><h3>{{ __('Administrative activity') }}</h3><p>{{ __('A record of changes to your platform') }}</p></div><x-icon name="shield" size="20"/></div>
 @forelse($activity as $entry)
 <div class="activity-row"><span class="avatar avatar-tiny">{{ $entry->actor?->initials() ?? 'CL' }}</span><div><strong>{{ \App\Support\UiText::activity($entry) }}</strong><p>{{ $entry->actor?->name ?? 'Command line' }} · {{ $entry->created_at->translatedFormat('d M Y, H:i') }}</p>@if(!empty($entry->changes['reason']))<p class="activity-reason">{{ $entry->changes['reason'] }}</p>@endif</div><span class="pill neutral">{{ \App\Support\UiText::action($entry->action) }}</span></div>
 @empty
 <div class="empty-state"><x-icon name="shield" size="28"/><h3>{{ __('A clear record, from here forward.') }}</h3><p>{{ __('Administrative changes will appear here as you manage your platform.') }}</p></div>
 @endforelse
</section>
@endsection
