<div class="vendor-editor-field">
    <label for="vendor-status">{{ __('vendors.vendor_status') }}</label>
    <select id="vendor-status" name="status">
        @foreach(\App\Models\Vendor::STATUSES as $status)
            <option value="{{ $status }}" @selected(old('status', $vendor->status) === $status)>{{ __('vendors.status_'.$status) }}</option>
        @endforeach
    </select>
    @error('status')<small class="text-danger">{{ $message }}</small>@enderror
</div>
