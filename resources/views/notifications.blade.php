@extends('layouts.app')
@section('title', __('inbox.title'))
@push('styles')
<link rel="stylesheet" href="{{ asset('css/inbox.css') }}?v={{ filemtime(public_path('css/inbox.css')) }}">
@endpush
@section('content')
<div class="inbox">
    <header class="inbox-hero">
        <div>
            <h1>{{ __('inbox.title') }}</h1>
            <p>{{ __('inbox.'.($admin ? 'admin_intro' : ($tasks ? 'vendor_intro' : 'personal_intro'))) }}</p>
        </div>
        <svg class="inbox-art" viewBox="0 0 260 128" fill="none" aria-hidden="true">
            <g stroke="#90bd9d" opacity=".48">
                <circle cx="145" cy="77" r="70"/><circle cx="145" cy="77" r="91"/><circle cx="145" cy="77" r="115"/>
            </g>
            <ellipse cx="144" cy="114" rx="60" ry="5" fill="#136249" opacity=".1"/>
            <g transform="rotate(-9 145 70)">
                <path d="M96 54 137 22Q144 16 151 22L192 54V98Q192 106 184 106H104Q96 106 96 98Z" fill="#105c46"/>
                <rect x="106" y="30" width="76" height="68" rx="6" fill="white" stroke="#d1e4d7"/>
                <path d="M119 45h24m-24 10h48m-48 10h35" stroke="#9ac9af" stroke-width="4" stroke-linecap="round"/>
                <path d="M96 54 144 83 192 54V98Q192 106 184 106H104Q96 106 96 98Z" fill="#309877"/>
                <path d="M97 102 137 75Q144 70 151 75L191 102Q190 106 184 106H104Q98 106 97 102Z" fill="#21785c"/>
            </g>
            <circle cx="181" cy="29" r="15" fill="#f6be55" stroke="#fff" stroke-width="4"/>
            <path d="M176 29l4 4 7-8" stroke="#654309" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M65 46h12m-6-6v12m139 26h9m-4-5v10" stroke="#408967" stroke-width="2" stroke-linecap="round"/>
        </svg>
    </header>
    <div @class(['inbox-layout','has-orders'=> $tasks !== null])>
    @if($tasks)
        <section class="inbox-card">
            <div class="inbox-head">
                <div class="inbox-title">
                    <h2>{{ $admin ? __('inbox.escalations') : __('procurement.inbox') }}</h2>
                    @if($pending)<span class="inbox-tag">{{ $pending }} {{ __('inbox.open') }}</span>@endif
                </div>
                <form class="inbox-search" method="get" action="{{ route('notifications') }}" role="search">
                    @if($filter !== 'all')<input type="hidden" name="filter" value="{{ $filter }}">@endif
                    <button aria-label="{{ __('inbox.search') }}"><x-icon name="search" size="17"/></button>
                    <input name="q" type="search" value="{{ $search }}" maxlength="100" placeholder="{{ __('inbox.search') }}" aria-label="{{ __('inbox.search') }}">
                    @if($search !== '')<a href="{{ route('notifications',['filter'=>$filter]) }}" aria-label="{{ __('inbox.reset') }}"><x-icon name="close" size="15"/></a>@endif
                </form>
            </div>
            @if(!$admin)
                <nav class="inbox-tabs" aria-label="{{ __('procurement.inbox') }}">
                    @foreach($counts as $key => $count)
                        <a href="{{ route('notifications', array_filter(['filter'=>$key === 'all' ? null : $key, 'q'=>$search], fn ($v)=> filled($v))) }}" @if($filter === $key) aria-current="page" @endif>
                            {{ __('inbox.'.$key) }} <span>{{ $count }}</span>
                        </a>
                    @endforeach
                </nav>
            @endif
            @forelse($tasks as $task)
                @php
                    $active = !$task->closed_at;
                    $stamp = $admin ? $task->escalated_at : $task->last_notice_at;
                    $url = $admin ? route('admin.orders.reminders') : route('orders.show', $task->order_id);
                    $tone = $admin ? 'alert' : ($active ? ($task->reminders ? 'waiting' : 'new') : 'done');
                    [$typeKey, $typeIcon] = $admin ? ['escalation', 'shield'] : ($task->reminders ? ['reminder', 'clock'] : ['new_order', 'box']);
                @endphp
                <article class="inbox-row tone-{{ $tone }}">
                    <span class="inbox-icon"><x-icon :name="$admin || ($active && $task->reminders) ? 'clock' : ($active ? 'box' : 'check')" size="20"/></span>
                    <div class="inbox-body">
                        <span class="inbox-type"><x-icon :name="$typeIcon" size="13"/>{{ __('inbox.type.'.$typeKey) }}</span>
                        <div class="inbox-line">
                            <a href="{{ $url }}"><bdi>{{ $task->order->number }}</bdi></a>
                            <span class="inbox-tag">{{ $admin ? __('procurement.escalated') : ($active ? __('inbox.open') : __('procurement.'.$task->reason)) }}</span>
                        </div>
                        <div class="inbox-meta">
                            <span>{{ $admin ? (app()->getLocale() === 'ar' ? $task->vendor->name_ar : $task->vendor->name_en) : ($task->reminders ? __('procurement.reminder',['count'=>$task->reminders]) : __('procurement.new')) }}</span>
                            <time datetime="{{ $stamp->toAtomString() }}" title="{{ $stamp->copy()->timezone(config('procurement.timezone'))->translatedFormat('d M Y H:i') }}">{{ $stamp->diffForHumans() }}</time>
                        </div>
                        @unless($admin)
                            @php
                                $message = app(\App\Services\ProcurementMessage::class)->values($task, app()->getLocale());
                            @endphp
                            <p class="inbox-summary">{{ __('procurement.summary', ['number' => $message['procurement_number'], 'products' => $message['products'], 'total' => $message['total_quantity'], 'date' => $message['ready_by']]) }}</p>
                        @endunless
                        @if($active)<p class="inbox-clears">{{ __($admin ? 'inbox.clears_admin' : 'inbox.clears_vendor') }}</p>@endif
                        @if(!$admin && $task->reminders)
                            <details class="inbox-history">
                                <summary>{{ __('inbox.history') }} ({{ $task->notices->count() }})</summary>
                                @foreach($task->notices as $notice)
                                    <div>{{ $notice->sequence ? __('procurement.reminder',['count'=>$notice->sequence]) : __('procurement.new') }}
                                        <time>{{ $notice->created_at->timezone(config('procurement.timezone'))->translatedFormat('d M · H:i') }}</time>
                                    </div>
                                @endforeach
                            </details>
                        @endif
                    </div>
                    @if($active && !$admin)
                        <form method="post" action="{{ route('notifications.acknowledge',$task->id) }}">
                            @csrf
                            <button class="inbox-ack" title="{{ __('procurement.hint') }}"><x-icon name="check" size="15"/>{{ __('procurement.ack') }}</button>
                        </form>
                    @else
                        <a class="inbox-link" href="{{ $url }}">{{ $admin ? __('inbox.review') : __('inbox.view') }}<x-icon name="arrow" size="15"/></a>
                    @endif
                </article>
            @empty
                <div class="inbox-empty"><x-icon name="check" size="26"/>
                    <h3>{{ $search !== '' ? __('inbox.nothing') : ($admin ? __('inbox.no_escalations') : ($filter === 'open' ? __('inbox.caught_up') : __('inbox.nothing'))) }}</h3>
                </div>
            @endforelse
            {{ $tasks->links() }}
        </section>
    @endif
    <section class="inbox-card inbox-personal">
        <div class="inbox-head">
            <div class="inbox-title">
                <h2>{{ __('inbox.personal') }}</h2>
                @if($unread)<span class="inbox-tag">{{ $unread }} {{ __('inbox.unread') }}</span>@endif
            </div>
        </div>
        @forelse($personal as $notification)
            @php
                $data = $notification->data;
                [$typeKey, $typeIcon, $typeTone] = match ($notification->type) {
                    \App\Notifications\CatalogueDecision::class => ['product_review', 'tag', 'info'],
                    \App\Notifications\CatalogueImportFinished::class => ['product_import', 'download', 'new'],
                    \App\Notifications\PickupReady::class => ['pickup', 'truck', 'waiting'],
                    \App\Notifications\VendorReturnUpdate::class => ['vendor_return', 'transfer', in_array($data['event'] ?? '', ['rejected', 'replacement_requested', 'sent'], true) ? 'waiting' : 'done'],
                    \App\Notifications\ReceivingDiscrepancy::class => ['receiving', 'inbound', 'alert'],
                    \App\Notifications\PickupUpdate::class => ['pickup', 'truck', in_array($data['event'] ?? '', ['rejected', 'exception', 'reassign_requested'], true) ? 'alert' : 'done'],
                    \App\Notifications\ProcurementUpdate::class => ['procurement', 'message', 'waiting'],
                    default => ['system', 'bell', 'done'],
                };
            @endphp
            <article @class(['inbox-row', 'tone-'.$typeTone, 'is-unread'=>$notification->unread()])>
                <span class="inbox-icon"><x-icon :name="$typeIcon" size="18"/></span>
                <div class="inbox-body">
                    <span class="inbox-type"><x-icon :name="$typeIcon" size="13"/>{{ __('inbox.type.'.$typeKey) }}</span>
                    @php($say = \App\Http\Controllers\NotificationController::present($data, $admin))
                    @if($say['url'])
                        <a class="inbox-open" href="{{ route('notifications.open', $notification->id) }}"><strong><bdi>{{ $say['title'] }}</bdi></strong></a>
                    @else
                        <strong><bdi>{{ $say['title'] }}</bdi></strong>
                    @endif
                    @if($say['message'])<p>{{ $say['message'] }}</p>@endif
                    @if($say['url'])
                        <a class="inbox-link" href="{{ route('notifications.open', $notification->id) }}">{{ __('inbox.open_link') }} <x-icon name="arrow" size="15"/></a>
                    @endif
                    @if(!empty($data['reason']))<p>{{ $data['reason'] }}</p>@endif
                    <div class="inbox-meta">
                        <time datetime="{{ $notification->created_at->toAtomString() }}">{{ $notification->created_at->diffForHumans() }}</time>
                        @if($notification->unread())
                            <form method="post" action="{{ route('notifications.read',$notification->id) }}">
                                @csrf
                                <button class="inbox-link">{{ __('inbox.read') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="inbox-empty">
                <span><x-icon name="mail" size="28"/></span>
                <h3>{{ __('inbox.empty') }}</h3>
                <p>{{ __('inbox.updates') }}</p>
            </div>
        @endforelse
        {{ $personal->links() }}
    </section>
    </div>
</div>
@endsection
