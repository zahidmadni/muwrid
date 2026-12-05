<div @class(['vendor-editor-field', 'vendor-editor-field-wide' => $type === 'textarea'])>
    <label for="vendor-{{ $field }}">{{ __('vendors.'.$field) }}@if($required) <span class="vendor-required-marker" aria-hidden="true">*</span>@endif</label>
    @if($type === 'textarea')
        <textarea id="vendor-{{ $field }}" name="{{ $field }}" maxlength="{{ $max }}" dir="{{ $direction }}" @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif rows="3" @error($field) aria-invalid="true" aria-describedby="vendor-error-{{ $field }}" @enderror>{{ old($field, $value) }}</textarea>
    @else
        <input id="vendor-{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ old($field, $value) }}" dir="{{ $direction }}"
            @if($max) maxlength="{{ $max }}" @endif
            @if($field === 'pickup_sla_minutes') min="1" max="525600" step="1" @endif
            @if($field === 'latitude') min="-90" max="90" step="0.000001" @endif
            @if($field === 'longitude') min="-180" max="180" step="0.000001" @endif
            @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @required($required) @error($field) aria-invalid="true" aria-describedby="vendor-error-{{ $field }}" @enderror>
    @endif
    @error($field)<small id="vendor-error-{{ $field }}" class="text-danger">{{ $message }}</small>@enderror
</div>
