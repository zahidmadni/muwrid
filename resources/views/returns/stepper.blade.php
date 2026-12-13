{{-- Status stepper for a vendor return. --}}
@php($steps = $return->steps())
@php($at = array_search($return->status, $steps, true))
@php($reached = $return->events->pluck('to_status')->all())
<ol class="rtn-stepper" aria-label="{{ __('returns.progress') }}">
    @foreach($steps as $index => $step)
        @php($state = $return->status === 'rejected' ? (in_array($step, $reached, true) ? 'done' : 'skipped') : ($index < $at ? 'done' : ($index === $at ? 'current' : 'next')))
        <li class="is-{{ $state }}" @if($state === 'current') aria-current="step" @endif>
            <span aria-hidden="true">@if($state === 'done')<x-icon name="check" size="13"/>@else{{ $index + 1 }}@endif</span>
            <small>{{ __('returns.status.'.$step) }}</small>
        </li>
    @endforeach
    @if($return->status === 'rejected' || in_array('rejected', $reached, true))
        <li class="is-rejected" @if($return->status === 'rejected') aria-current="step" @endif><span aria-hidden="true">!</span><small>{{ __('returns.status.rejected') }}</small></li>
    @endif
</ol>
