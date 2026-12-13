{{-- Lines, evidence and history, shared by the admin and vendor pages. $fileRoute names the file download route. --}}
@php($zone = config('procurement.timezone'))
<section class="panel">
    <h2><x-icon name="box"/>{{ __('returns.lines') }}</h2>
    <div class="table-wrap">
        <table class="grn-table">
            <thead><tr><th>{{ __('buyer-order-details.product') }}</th><th>{{ __('buyer-order-details.sku') }}</th><th>{{ __('returns.quantity') }}</th></tr></thead>
            <tbody>
            @foreach($return->lines as $line)
                <tr><td>{{ $line->product?->name }}</td><td><bdi>{{ $line->product?->sku }}</bdi></td><td>{{ $line->quantity }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <dl class="grn-meta rtn-reason">
        <div><dt>{{ __('returns.reason') }}</dt><dd>{{ __('returns.reasons.'.$return->reason) }}</dd></div>
        @if($return->reason_note)<div><dt>{{ __('returns.reason_note') }}</dt><dd class="pickup-notes" dir="auto">{{ $return->reason_note }}</dd></div>@endif
        @if($return->inspection_notes)<div><dt>{{ __('returns.inspection_notes') }}</dt><dd class="pickup-notes" dir="auto">{{ $return->inspection_notes }}</dd></div>@endif
        <div><dt>{{ __('returns.replacement') }}</dt><dd>{{ __($return->replacement_required ? 'returns.yes' : 'returns.no') }}</dd></div>
        @if($return->vendor_response)<div><dt>{{ __('returns.vendor_response') }}</dt><dd class="pickup-notes" dir="auto">{{ $return->vendor_response }}</dd></div>@endif
        @if($return->disposition)<div><dt>{{ __('returns.disposition') }}</dt><dd>{{ __('returns.dispositions.'.$return->disposition) }}@if($return->return_cost !== null) · {{ number_format($return->return_cost / 100, 2) }} {{ __('returns.currency') }}@endif</dd></div>@endif
    </dl>
</section>

<section class="panel">
    <h2><x-icon name="camera"/>{{ __('returns.evidence') }} <span class="pk-count">{{ $return->files->count() }}</span></h2>
    @if($return->files->isEmpty())
        <p class="pickup-hint">{{ __('returns.no_files') }}</p>
    @else
        <ul class="rtn-gallery">
            @foreach($return->files as $file)
                @php($url = route($fileRoute, [$return->id, $file->id]))
                <li>
                    <a href="{{ $url }}" target="_blank" rel="noopener">
                        @if($file->isImage())
                            <img src="{{ $url }}" alt="{{ $file->name }}" loading="lazy">
                        @else
                            <span class="rtn-file"><x-icon name="file"/></span>
                        @endif
                        <small><bdi>{{ \Illuminate\Support\Str::limit($file->name, 28) }}</bdi></small>
                        <small class="rtn-side">{{ __('returns.sides.'.$file->side) }}</small>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
    @if($uploadRoute ?? null)
        <form class="pickup-form rtn-upload" method="post" action="{{ $uploadRoute }}" enctype="multipart/form-data">
            @csrf
            <label>{{ __('returns.add_files') }}
                <input type="file" name="files[]" multiple accept="image/*,application/pdf" required>
            </label>
            @error('files')<small class="text-danger">{{ $message }}</small>@enderror
            @error('files.*')<small class="text-danger">{{ $message }}</small>@enderror
            <button class="btn btn-light">{{ __('returns.upload') }}</button>
        </form>
    @endif
</section>

<section class="panel pickup-timeline">
    <h2><x-icon name="clock"/>{{ __('returns.history') }}</h2>
    <ol>
        @foreach($return->events->reverse() as $event)
            <li @class(['is-rejected' => $event->to_status === 'rejected'])>
                <div class="pickup-timeline-head">
                    <strong>{{ __('returns.status.'.$event->to_status) }}</strong>
                    <time datetime="{{ $event->created_at->toAtomString() }}">{{ $event->created_at->timezone($zone)->translatedFormat('d M Y · H:i') }}</time>
                </div>
                <small>{{ $event->user?->name ?? '—' }}@if($event->from_status) · {{ __('returns.status.'.$event->from_status) }} → {{ __('returns.status.'.$event->to_status) }}@endif</small>
                @if($event->note)<p class="pickup-notes" dir="auto">{{ $event->note }}</p>@endif
            </li>
        @endforeach
    </ol>
</section>
