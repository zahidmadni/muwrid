@if(!$task->closed_at)
    <form method="post" action="{{ route('notifications.acknowledge',$task->id) }}">
        @csrf
        <button class="btn btn-small btn-light">{{ __('procurement.ack') }}</button>
    </form>
@else
    <small>{{ __('procurement.closed') }} · {{ __('procurement.'.$task->reason) }}</small>
@endif
