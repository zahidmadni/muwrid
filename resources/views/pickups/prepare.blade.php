<form id="prepare-pickup" class="panel bod-panel pickup-form" method="post" action="{{ route('pickups.store',$order['id']) }}">
    @csrf
    <input type="hidden" name="revision" value="{{ $pickups->count() }}">
    <div>
        <h2><x-icon name="truck"/>{{ __('pickups.prepare') }}</h2>
        <p>{{ __('pickups.hint') }}</p>
    </div>
    <div class="bod-table-wrap">
        <table class="bod-table">
            <thead><tr><th>{{ __('buyer-order-details.product') }}</th><th>{{ __('pickups.remaining') }}</th><th>{{ __('pickups.ready') }}</th></tr></thead>
            <tbody>
            @foreach($items as $item)
                @continue($remaining[$item->id] <= 0)
                <tr>
                    <td><label for="qty-{{ $item->id }}">{{ $item->name }} <bdi>{{ $item->product->sku }}</bdi></label></td>
                    <td><span class="bod-mobile-label">{{ __('pickups.remaining') }}</span>{{ $remaining[$item->id] }}</td>
                    <td><span class="bod-mobile-label">{{ __('pickups.ready') }}</span><input id="qty-{{ $item->id }}" class="pickup-qty" type="number" min="0" required max="{{ $remaining[$item->id] }}" name="quantities[{{ $item->id }}]" value="{{ old('quantities.'.$item->id,$remaining[$item->id]) }}"></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="pickup-fields">
        <label>{{ __('pickups.cartons') }}<input type="number" min="1" name="cartons" value="{{ old('cartons') }}"></label>
        <label>{{ __('pickups.weight') }}<input type="number" min="0.001" step="0.001" name="weight_kg" value="{{ old('weight_kg') }}"></label>
        <label>{{ __('pickups.dimensions') }}<input name="dimensions" maxlength="120" placeholder="40 × 30 × 20" value="{{ old('dimensions') }}"></label>
    </div>
    <label>{{ __('pickups.instructions') }}<textarea rows="2" maxlength="1500" name="instructions">{{ old('instructions') }}</textarea></label>
    <button class="btn btn-primary"><x-icon name="truck"/>{{ __('vendors.order_menu.ready') }}</button>
</form>
