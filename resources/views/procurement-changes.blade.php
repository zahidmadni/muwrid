{{-- List of change requests on a procurement. Needs $task; set $reviewable to show Approve and Reject. --}}
@php($reviewable = $reviewable ?? false)
@if($task->changes->isNotEmpty())
    <div class="pa-changes">
        <h3><x-icon name="adjustments"/>{{ __('procurement-actions.changes') }}</h3>
        <ul>
            @foreach($task->changes as $change)
                <li @class(['pa-change', 'pa-change-'.$change->status])>
                    <div class="pa-change-main">
                        <div>
                            <strong>{{ __('procurement-actions.fields.'.$change->field) }}</strong>
                            <span class="pa-muted">· {{ $change->item?->name ?? __('procurement-actions.order_level') }}</span>
                        </div>
                        <div class="pa-values"><bdi>{{ $change->display($change->original) }}</bdi><span aria-hidden="true">{{ app()->isLocale('ar') ? '←' : '→' }}</span><bdi class="pa-new">{{ $change->display($change->proposed) }}</bdi></div>
                        @if($change->note)<p class="pa-note">{{ $change->note }}</p>@endif
                        @if($change->auto_approved)<p class="pa-note pa-review-note">{{ __('procurement-actions.auto_approved_note') }}</p>
                        @elseif($change->review_note)<p class="pa-note pa-review-note"><strong>{{ __('procurement-actions.side_admin') }}:</strong> {{ $change->review_note }}</p>@endif
                    </div>
                    <span class="pa-badge pa-badge-{{ $change->status }}">{{ $change->auto_approved ? __('procurement-actions.auto_approved') : __('procurement-actions.statuses.'.$change->status) }}</span>
                    @if($reviewable && $change->status === 'pending')
                        @php($reviewErrors = $errors->getBag('review'.$change->id))
                        <form class="pa-review" method="post" action="{{ route('admin.procurements.review', $change) }}">
                            @csrf
                            <label class="pa-sr" for="review-note-{{ $change->id }}">{{ __('procurement-actions.review_note') }}</label>
                            <input id="review-note-{{ $change->id }}" name="note" maxlength="1000" value="{{ $reviewErrors->any() ? old('note') : '' }}"
                                placeholder="{{ __('procurement-actions.review_note') }} · {{ __('procurement-actions.review_note_required') }}">
                            <button class="btn btn-small btn-primary" name="decision" value="approved"><x-icon name="check"/>{{ __('procurement-actions.approve') }}</button>
                            <button class="btn btn-small btn-danger" name="decision" value="rejected"><x-icon name="close"/>{{ __('procurement-actions.reject') }}</button>
                            @foreach($reviewErrors->all() as $message)<p class="pa-error">{{ $message }}</p>@endforeach
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
@endif
