@foreach($attachmentFields ?? \App\Models\Vendor::ATTACHMENTS as $field)
    <div class="vendor-editor-field vendor-editor-upload">
        <label for="vendor-{{ $field }}">{{ __('vendors.'.$field) }}</label>
        <small id="vendor-formats-{{ $field }}">{{ $field === 'cr_document' ? __('vendors.document_formats') : __('vendors.image_formats') }}</small>
        <input id="vendor-{{ $field }}" name="{{ $field }}" type="file" accept="{{ $field === 'cr_document' ? 'application/pdf,image/jpeg,image/png' : 'image/jpeg,image/png,image/webp' }}" aria-describedby="vendor-formats-{{ $field }}@error($field) vendor-error-{{ $field }}@enderror" @error($field) aria-invalid="true" @enderror>
        @if($vendor->{$field})
            <a class="vendor-editor-back" href="{{ route('admin.vendors.attachments.download', [$vendor, $field]) }}">{{ __('vendors.download_attachment') }}</a>
        @endif
        @error($field)<small id="vendor-error-{{ $field }}" class="text-danger">{{ $message }}</small>@enderror
    </div>
@endforeach
