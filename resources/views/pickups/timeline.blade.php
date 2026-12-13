<section class="panel pickup-timeline" aria-labelledby="pickup-timeline-title">
    <h2 id="pickup-timeline-title"><x-icon name="clock"/>{{ __('pickups.timeline.title') }}</h2>
    @if($pickup->events->isEmpty())
        <p class="pickup-hint">{{ __('pickups.timeline.empty') }}</p>
    @else
        <ol>
            @foreach($pickup->events->reverse() as $event)
                <li @class(['is-'.$event->type])>
                    <div class="pickup-timeline-head">
                        <strong>{{ __('pickups.events.'.$event->type) }}</strong>
                        <time datetime="{{ $event->created_at->toAtomString() }}">{{ $event->created_at->timezone($zone)->translatedFormat('d M Y · H:i') }}</time>
                    </div>
                    <small>{{ $event->user?->name ?? '—' }}@if($event->to_status && $event->to_status !== $event->from_status) · {{ __('pickups.'.$event->to_status) }}@endif</small>
                    @if($event->reason)
                        <p>{{ __(($event->type === 'rejected' ? 'pickups.reject_reasons.' : 'pickups.problems.').$event->reason) }}</p>
                    @endif
                    @if($event->note)<p class="pickup-notes" dir="auto">{{ $event->note }}</p>@endif
                    @if($event->photo_path && $proofs)
                        <a class="text-link" target="_blank" rel="noopener" href="{{ route('pickups.events.photo', [$pickup->id, $event->id]) }}"><x-icon name="camera" size="15"/>{{ __('pickups.timeline.photo') }}</a>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif
</section>
