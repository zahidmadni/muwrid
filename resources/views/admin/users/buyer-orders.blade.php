<div data-order-results>
    <form method="GET" action="{{ route('admin.buyers.show', $member) }}#buyer-orders" class="buyer-order-toolbar" data-order-filter>
        <div class="buyer-order-search">
            <x-icon name="search" size="17"/>
            <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="80"
                placeholder="{{ __('buyers.search_orders') }}" aria-label="{{ __('buyers.search_orders') }}">
        </div>
        <label class="buyer-status-filter">
            <span class="sr-only">{{ __('dashboard.status') }}</span>
            <select name="status">
                <option value="">{{ __('dashboard.all_statuses') }}</option>
                @foreach($statuses as $status)
                    <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ \App\Support\UiText::status($status) }}</option>
                @endforeach
            </select>
        </label>
        <button class="btn btn-primary">{{ __('dashboard.filter') }}</button>
        @if($filters['q'] !== '' || $filters['status'] !== '')
            <a class="text-link" href="{{ route('admin.buyers.show', $member) }}#buyer-orders" data-order-navigation>{{ __('dashboard.reset') }}</a>
        @endif
    </form>
    @if($history->isNotEmpty())
        <div class="table-wrap buyer-order-table">
            <table>
                <thead><tr>
                    <th scope="col">{{ __('dashboard.order') }}</th>
                    <th scope="col">{{ __('dashboard.date') }}</th>
                    <th scope="col">{{ __('dashboard.status') }}</th>
                    <th scope="col">{{ __('dashboard.total') }}</th>
                </tr></thead>
                <tbody>
                @foreach($history as $order)
                    <tr>
                        <td>
                            @can('admin.orders')
                                <a class="buyer-order-link" href="{{ route('admin.orders.show', $order) }}"><bdi>{{ $order->number }}</bdi></a>
                            @else
                                <bdi>{{ $order->number }}</bdi>
                            @endcan
                        </td>
                        <td><time datetime="{{ $order->created_at?->toDateString() }}">{{ $order->created_at?->translatedFormat('d M Y') ?? '—' }}</time></td>
                        <td><span class="pill {{ $order->status }}"><span class="pill-dot"></span>{{ \App\Support\UiText::status($order->status) }}</span></td>
                        <td class="buyer-order-amount"><x-riyal-amount :amount="$order->total / 100" :decimals="2"/></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="buyer-empty">
            <span class="buyer-symbol"><x-icon name="bag" size="20"/></span>
            <p>{{ $filters['q'] !== '' || $filters['status'] !== '' ? __('buyers.no_matching_orders') : __('dashboard.no_orders_to_show') }}</p>
        </div>
    @endif
    @if($history->hasPages())
        <nav class="buyer-order-pagination" aria-label="{{ __('Pagination') }}">
            <span>{{ __('buyers.history_page', ['page' => $history->currentPage()]) }}</span>
            <div>
                @if($history->previousPageUrl())<a class="btn btn-light btn-small" href="{{ $history->previousPageUrl() }}" data-order-navigation>{{ __('Previous') }}</a>@endif
                @if($history->nextPageUrl())<a class="btn btn-light btn-small" href="{{ $history->nextPageUrl() }}" data-order-navigation>{{ __('Next') }}</a>@endif
            </div>
        </nav>
    @endif
</div>
