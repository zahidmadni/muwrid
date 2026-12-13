{{-- Actions for the courier the pickup is assigned to (doc 8.3). --}}
@php($status = $pickup->status)
@php($bags = ['reject' => $errors->getBag('pickupReject'), 'picked_up' => $errors->getBag('pickupPickedUp'), 'delivered' => $errors->getBag('pickupDelivered'), 'problem' => $errors->getBag('pickupProblem'), 'reassign' => $errors->getBag('pickupReassign')])
<section class="panel pickup-courier" aria-labelledby="pickup-courier-title">
    <h2 id="pickup-courier-title"><x-icon name="truck"/>{{ __('pickups.courier.title') }}</h2>
    <p class="pickup-hint">{{ __('pickups.courier.hint_'.$status) }}</p>

    @if($pickup->reassign_requested_at)
        <p class="pickup-alert is-info" role="status">{{ __('pickups.courier.reassign_pending', ['time' => $pickup->reassign_requested_at->timezone($zone)->translatedFormat('d M Y · H:i')]) }}</p>
    @endif

    <div class="pickup-courier-actions">
        @if($status === 'assigned')
            <form method="post" action="{{ route('pickups.accept', $pickup) }}">
                @csrf
                <button class="btn btn-primary pickup-big-btn"><x-icon name="check"/>{{ __('pickups.courier.accept') }}</button>
            </form>
            <details class="pickup-disclosure is-danger" @if($bags['reject']->any()) open @endif>
                <summary>{{ __('pickups.courier.reject') }}</summary>
                <form class="pickup-form" method="post" action="{{ route('pickups.reject', $pickup) }}">
                    @csrf
                    <label>{{ __('pickups.courier.reason') }}
                        <select name="reason" required>
                            <option value="">—</option>
                            @foreach(\App\Services\CourierPickupActions::REJECT_REASONS as $reason)
                                <option value="{{ $reason }}" @selected(old('reason') === $reason && $bags['reject']->any())>{{ __('pickups.reject_reasons.'.$reason) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>{{ __('pickups.courier.note') }}
                        <textarea name="note" rows="2" maxlength="1500" placeholder="{{ __('pickups.courier.note_other') }}">{{ $bags['reject']->any() ? old('note') : '' }}</textarea>
                    </label>
                    @foreach($bags['reject']->all() as $message)<small class="text-danger">{{ $message }}</small>@endforeach
                    <button class="btn btn-danger pickup-big-btn">{{ __('pickups.courier.confirm_reject') }}</button>
                </form>
            </details>
        @endif

        @foreach(['accepted' => ['picked_up', 'pickedUp', 'box'], 'picked_up' => ['delivered', 'delivered', 'inbound']] as $when => [$step, $routeName, $icon])
            @if($status === $when)
                <details class="pickup-disclosure is-primary" open>
                    <summary>{{ __('pickups.courier.mark_'.$step) }}</summary>
                    <form class="pickup-form" method="post" action="{{ route('pickups.'.$routeName, $pickup) }}" enctype="multipart/form-data">
                        @csrf
                        <label class="pickup-camera">
                            <span><x-icon name="camera"/>{{ __('pickups.courier.photo_'.$step) }}</span>
                            <input type="file" name="photo" accept="image/*" capture="environment" required>
                            <small class="pickup-hint">{{ __('pickups.courier.photo_hint') }}</small>
                        </label>
                        @if($step === 'delivered' && $pickup->isDelivery())
                            <label>{{ __('fulfilment.receiver_name') }}
                                <input name="receiver_name" maxlength="120" required value="{{ old('receiver_name') }}" autocomplete="off">
                            </label>
                        @endif
                        <label>{{ __('pickups.courier.note_optional') }}
                            <textarea name="note" rows="2" maxlength="1500">{{ $bags[$step]->any() ? old('note') : '' }}</textarea>
                        </label>
                        @foreach($bags[$step]->all() as $message)<small class="text-danger">{{ $message }}</small>@endforeach
                        <button class="btn btn-primary pickup-big-btn">{{ __('pickups.courier.confirm_'.$step) }}</button>
                    </form>
                </details>
            @endif
        @endforeach

        @if(in_array($status, ['assigned', 'accepted', 'picked_up'], true))
            <details class="pickup-disclosure is-danger" @if($bags['problem']->any()) open @endif>
                <summary>{{ __('pickups.courier.problem') }}</summary>
                <form class="pickup-form" method="post" action="{{ route('pickups.problem', $pickup) }}" enctype="multipart/form-data">
                    @csrf
                    <label>{{ __('pickups.courier.reason') }}
                        <select name="reason" required>
                            <option value="">—</option>
                            @foreach(\App\Services\CourierPickupActions::PROBLEMS as $reason)
                                <option value="{{ $reason }}" @selected(old('reason') === $reason && $bags['problem']->any())>{{ __('pickups.problems.'.$reason) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>{{ __('pickups.courier.note') }}
                        <textarea name="note" rows="2" maxlength="1500" placeholder="{{ __('pickups.courier.note_other') }}">{{ $bags['problem']->any() ? old('note') : '' }}</textarea>
                    </label>
                    <label class="pickup-camera">
                        <span><x-icon name="camera"/>{{ __('pickups.courier.photo_optional') }}</span>
                        <input type="file" name="photo" accept="image/*" capture="environment">
                    </label>
                    @foreach($bags['problem']->all() as $message)<small class="text-danger">{{ $message }}</small>@endforeach
                    <button class="btn btn-danger pickup-big-btn">{{ __('pickups.courier.send_problem') }}</button>
                </form>
            </details>
        @endif

        @if(in_array($status, ['assigned', 'accepted'], true) && ! $pickup->reassign_requested_at)
            <details class="pickup-disclosure" @if($bags['reassign']->any()) open @endif>
                <summary>{{ __('pickups.courier.reassign') }}</summary>
                <form class="pickup-form" method="post" action="{{ route('pickups.reassignment', $pickup) }}">
                    @csrf
                    <label>{{ __('pickups.courier.reassign_note') }}
                        <textarea name="note" rows="2" maxlength="1500" required>{{ $bags['reassign']->any() ? old('note') : '' }}</textarea>
                    </label>
                    @foreach($bags['reassign']->all() as $message)<small class="text-danger">{{ $message }}</small>@endforeach
                    <button class="btn btn-light pickup-big-btn">{{ __('pickups.courier.send_reassign') }}</button>
                </form>
            </details>
        @endif
    </div>
</section>
