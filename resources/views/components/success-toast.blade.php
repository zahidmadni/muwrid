@props(['template' => false])

@if($template || session('success'))
    @once($template ? 'success-toast-template' : 'success-toast-flash')
        @if($template)<template id="success-toast-template">@endif
        <div class="success-toast-stack" data-success-toast>
            <div class="success-toast">
                <span class="success-toast-icon" aria-hidden="true"><x-icon name="check" size="20"/>@if($template)<x-icon name="trash" size="19"/>@endif</span>
                <strong role="status">{{ $template ? '' : __(session('success')) }}</strong>
                <button type="button" class="success-toast-close" aria-label="{{ __('Dismiss') }}">
                    <x-icon name="close" size="16"/>
                </button>
            </div>
        </div>
        @if($template)</template>@endif
    @endonce
@endif
