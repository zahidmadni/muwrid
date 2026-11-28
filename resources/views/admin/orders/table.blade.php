<div class="table-wrap"><table><thead><tr><th>{{ __('Order') }}</th><th>{{ __('Company') }}</th><th>{{ __('Placed by') }}</th><th>{{ __('Total') }}</th><th>{{ __('Status') }}</th><th>{{ __('Date') }}</th><th><span class="sr-only">{{ __('Details') }}</span></th></tr></thead><tbody>
@forelse($orders as $order)
<tr><td><a class="order-number" href="{{ route('admin.orders.show',$order) }}">{{ $order->number }}</a></td><td>{{ $order->company->name }}</td><td>{{ $order->user->name }}</td><td class="amount">{{ __('SAR :value1', ['value1' => number_format($order->total/100,2)]) }}</td><td><span class="pill {{ $order->status }}"><span class="pill-dot"></span>{{ __(ucfirst($order->status)) }}</span></td><td>{{ $order->created_at->translatedFormat('d M Y') }}</td><td><a class="icon-button" href="{{ route('admin.orders.show',$order) }}" aria-label="{{ __('Manage order :value1', ['value1' => $order->number]) }}"><x-icon name="chevron" size="15"/></a></td></tr>
@empty
<tr><td colspan="7"><div class="empty-state"><x-icon name="box" size="30"/><h3>{{ __('No orders to show.') }}</h3><p>{{ __('Company purchasing requests will appear here.') }}</p></div></td></tr>
@endforelse
</tbody></table></div>
