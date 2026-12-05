<div class="table-wrap"><table><thead><tr><th>{{ __('dashboard.order') }}</th><th>{{ __('dashboard.company_7a19949') }}</th><th>{{ __('dashboard.placed_by') }}</th><th>{{ __('dashboard.total') }}</th><th>{{ __('dashboard.status') }}</th><th>{{ __('dashboard.date') }}</th><th><span class="sr-only">{{ __('dashboard.details') }}</span></th></tr></thead><tbody>
@forelse($orders as $order)
<tr><td><a class="order-number" href="{{ route('admin.orders.show',$order) }}">{{ $order->number }}</a></td><td>{{ $order->company->name }}</td><td>{{ $order->user->name }}</td><td class="amount"><x-riyal-amount :amount="$order->total/100" :decimals="2"/></td><td><span class="pill {{ $order->status }}"><span class="pill-dot"></span>{{ __(ucfirst($order->status)) }}</span></td><td>{{ $order->created_at->translatedFormat('d M Y') }}</td><td><a class="icon-button" href="{{ route('admin.orders.show',$order) }}" aria-label="{{ __('dashboard.manage_order_value1', ['value1' => $order->number]) }}"><x-icon name="chevron" size="15"/></a></td></tr>
@empty
<tr><td colspan="7"><div class="empty-state"><x-icon name="box" size="30"/><h3>{{ __('dashboard.no_orders_to_show') }}</h3><p>{{ __('dashboard.company_purchasing_requests_will_appear_here') }}</p></div></td></tr>
@endforelse
</tbody></table></div>
