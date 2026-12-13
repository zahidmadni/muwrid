{{-- Orders waiting for the next outbound step, each with its action button. --}}
@if($orders->isNotEmpty())
    <section class="panel grn-awaiting" aria-labelledby="ob-ready-title">
        <h2 id="ob-ready-title"><x-icon name="{{ $icon }}"/>{{ $heading }} <span class="pk-count">{{ $orders->count() }}</span></h2>
        <ul>
            @foreach($orders as $order)
                <li>
                    <span>
                        <strong><bdi>{{ $order->number }}</bdi></strong>
                        <small>{{ $order->company?->name ?? '' }} {{ __('order-workspace.statuses.'.$order->status) }}</small>
                    </span>
                    @if($method === 'get')
                        <a class="btn btn-primary" href="{{ route($route, $order->id) }}">{{ $label }}</a>
                    @else
                        <form method="post" action="{{ route($route, $order->id) }}">@csrf<button class="btn btn-primary">{{ $label }}</button></form>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
@endif
