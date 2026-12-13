@extends('layouts.admin')
@section('title', __('procurement.title'))
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/procurements.css') }}?v={{ filemtime(public_path('css/procurements.css')) }}">
@endpush
@section('content')
@php($zone = config('procurement.timezone'))
@php($locale = app()->getLocale())
@php($whatsapp = (bool) config('procurement.whatsapp.enabled'))
@php($groups = [
    'timing' => ['clock', ['interval_hours' => 'unit_hours', 'window_start' => null, 'window_end' => null]],
    'limits' => ['shield', ['max_reminders' => 'unit_reminders', 'escalate_after' => 'unit_reminders', 'expiry_hours' => 'unit_hours']],
    'whatsapp' => ['message', ['max_retries' => 'unit_times', 'retry_minutes' => 'unit_minutes']],
])
@php($settingsArray = collect((array) $settings)->except('id'))
@php($grouped = collect($groups)->flatMap(fn ($group) => array_keys($group[1]))->all())
@php($extra = $settingsArray->keys()->diff($grouped)->diff(['warehouse_first', 'qty_auto_approve', 'qty_auto_max_percent', 'qty_auto_max_units']))
<div class="proc-page">
    <header class="proc-hero">
        <span class="proc-hero-icon"><x-icon name="bell"/></span>
        <div class="proc-hero-copy">
            <h1>{{ __('procurement.title') }}</h1>
            <p>{{ __('procurement.subtitle') }}</p>
        </div>
        <div class="proc-hero-actions">
        <span @class(['proc-pill', 'is-on' => $whatsapp]) title="{{ $whatsapp ? __('procurement.enabled') : __('procurement.app_only') }}">
            <x-icon name="phone" size="14"/>{{ $whatsapp ? __('procurement.whatsapp_on') : __('procurement.whatsapp_off') }}
        </span>
        <button type="button" class="proc-gear" data-proc-open aria-haspopup="dialog" aria-controls="proc-settings" title="{{ __('procurement.settings_title') }}">
            <x-icon name="settings" size="18"/><span>{{ __('procurement.settings') }}</span>
        </button>
        </div>
    </header>

    <div class="proc-stats">
        @foreach(['open' => 'clock', 'escalated' => 'bell', 'closed' => 'check', 'sent' => 'mail'] as $stat => $icon)
            <div @class(['proc-stat', 'proc-stat-'.$stat])>
                <span class="proc-stat-icon"><x-icon :name="$icon" size="18"/></span>
                <div>
                    <strong>{{ number_format($stats[$stat] ?? 0) }}</strong>
                    <span>{{ __('procurement.stat_'.$stat) }}</span>
                </div>
            </div>
        @endforeach
    </div>

    @php($settingsErrors = $errors->hasAny($settingsArray->keys()->all()))
    <dialog class="proc-dialog" id="proc-settings" aria-labelledby="proc-settings-title" @if($settingsErrors) data-open-on-load @endif>
    <form class="proc-settings" method="post" action="{{ route('admin.orders.reminders.save') }}">
        @csrf
        <div class="proc-panel-head proc-dialog-head">
            <h2 id="proc-settings-title"><x-icon name="settings" size="18"/>{{ __('procurement.settings_title') }}</h2>
            <button type="button" class="proc-dialog-close" data-proc-close aria-label="{{ __('procurement.close_dialog') }}"><x-icon name="close" size="18"/></button>
            <p class="proc-note"><x-icon name="help" size="14"/><span>{{ __('procurement.rules') }} · <bdi>{{ $zone }}</bdi></span></p>
        </div>
        <div class="proc-groups">
            @if($settingsArray->has('warehouse_first'))
                <fieldset class="proc-group">
                    <legend><span class="proc-group-icon"><x-icon name="box" size="16"/></span>{{ __('procurement.group_routing') }}</legend>
                    <p class="proc-group-hint">{{ __('procurement.group_routing_hint') }}</p>
                    <input type="hidden" name="warehouse_first" value="0">
                    <label class="proc-switch">
                        <input type="checkbox" name="warehouse_first" value="1" @checked(old('warehouse_first', $settingsArray['warehouse_first']))>
                        <span>{{ __('procurement.warehouse_first') }}</span>
                    </label>
                    @error('warehouse_first')<small class="proc-error" role="alert">{{ $message }}</small>@enderror
                </fieldset>
            @endif
            @if($settingsArray->has('qty_auto_approve'))
                <fieldset class="proc-group">
                    <legend><span class="proc-group-icon"><x-icon name="check" size="16"/></span>{{ __('procurement.group_auto') }}</legend>
                    <p class="proc-group-hint">{{ __('procurement.group_auto_hint') }}</p>
                    <input type="hidden" name="qty_auto_approve" value="0">
                    <label class="proc-switch">
                        <input type="checkbox" name="qty_auto_approve" value="1" @checked(old('qty_auto_approve', $settingsArray['qty_auto_approve']))>
                        <span>{{ __('procurement.qty_auto_approve') }}</span>
                    </label>
                    @foreach(['qty_auto_max_percent' => 'unit_percent', 'qty_auto_max_units' => 'unit_units'] as $key => $unit)
                        <label class="proc-field">
                            <span>{{ __('procurement.'.$key) }}</span>
                            <span class="proc-input has-unit"><input required type="number" min="{{ $key === 'qty_auto_max_units' ? 0 : 1 }}" name="{{ $key }}" value="{{ old($key, $settingsArray[$key]) }}" @error($key) aria-invalid="true" @enderror><em>{{ __('procurement.'.$unit) }}</em></span>
                            @error($key)<small class="proc-error" role="alert">{{ $message }}</small>@enderror
                        </label>
                    @endforeach
                </fieldset>
            @endif
            @foreach($groups as $group => [$icon, $fields])
                <fieldset class="proc-group">
                    <legend><span class="proc-group-icon"><x-icon :name="$icon" size="16"/></span>{{ __('procurement.group_'.$group) }}</legend>
                    <p class="proc-group-hint">{{ __('procurement.group_'.$group.'_hint') }}</p>
                    @foreach($fields as $key => $unit)
                        @continue(! $settingsArray->has($key))
                        <label class="proc-field">
                            <span>{{ __('procurement.'.$key) }}</span>
                            <span @class(['proc-input', 'has-unit' => $unit])>
                                <input required type="{{ str_starts_with($key,'window_') ? 'time' : 'number' }}" @unless(str_starts_with($key,'window_')) min="0" @endunless name="{{ $key }}" value="{{ old($key, $settingsArray[$key]) }}" @error($key) aria-invalid="true" @enderror>
                                @if($unit)<em>{{ __('procurement.'.$unit) }}</em>@endif
                            </span>
                            @error($key)<small class="proc-error" role="alert">{{ $message }}</small>@enderror
                        </label>
                    @endforeach
                </fieldset>
            @endforeach
            @if($extra->isNotEmpty())
                <fieldset class="proc-group">
                    @foreach($extra as $key)
                        <label class="proc-field">
                            <span>{{ __('procurement.'.$key) }}</span>
                            <span class="proc-input"><input required type="{{ str_starts_with($key,'window_') ? 'time' : 'number' }}" name="{{ $key }}" value="{{ old($key, $settingsArray[$key]) }}"></span>
                            @error($key)<small class="proc-error" role="alert">{{ $message }}</small>@enderror
                        </label>
                    @endforeach
                </fieldset>
            @endif
        </div>
        <div class="proc-panel-foot">
            <p class="proc-channel"><x-icon :name="$whatsapp ? 'phone' : 'bell'" size="15"/>{{ $whatsapp ? __('procurement.enabled') : __('procurement.app_only') }}</p>
            <div class="proc-dialog-actions">
                <button type="button" class="btn btn-light" data-proc-close>{{ __('procurement.cancel') }}</button>
                <button class="btn btn-primary"><x-icon name="check" size="16"/>{{ __('procurement.save') }}</button>
            </div>
        </div>
    </form>
    </dialog>
    <script>
        (() => {
            const dialog = document.getElementById('proc-settings');
            if (!dialog || typeof dialog.showModal !== 'function') return;
            let opener = null;
            const open = (trigger) => { opener = trigger || null; dialog.showModal(); dialog.querySelector('input:not([type=hidden])')?.focus(); document.documentElement.classList.add('proc-modal-open'); };
            document.querySelectorAll('[data-proc-open]').forEach((btn) => btn.addEventListener('click', () => open(btn)));
            dialog.querySelectorAll('[data-proc-close]').forEach((btn) => btn.addEventListener('click', () => dialog.close()));
            dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
            dialog.addEventListener('close', () => { document.documentElement.classList.remove('proc-modal-open'); opener?.focus(); });
            if (dialog.hasAttribute('data-open-on-load')) { open(document.querySelector('[data-proc-open]')); dialog.querySelector('[aria-invalid=true]')?.focus(); }
        })();
    </script>

    <section class="panel proc-panel proc-log">
        <div class="proc-panel-head">
            <h2><x-icon name="file" size="18"/>{{ __('procurement.log') }} <span class="proc-count">{{ $tasks->total() }}</span></h2>
        </div>
        @if($tasks->isEmpty())
            <div class="proc-empty">
                <span class="proc-empty-icon"><x-icon name="bell"/></span>
                <h3>{{ __('procurement.empty') }}</h3>
                <p>{{ __('procurement.empty_hint') }}</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="proc-table">
                    <thead><tr>
                        <th scope="col">{{ __('procurement.order_vendor') }}</th>
                        <th scope="col">{{ __('dashboard.status') }}</th>
                        <th scope="col">{{ __('procurement.activity') }}</th>
                        <th scope="col">{{ __('procurement.action') }}</th>
                    </tr></thead>
                    <tbody>
                    @foreach($tasks as $task)
                        @php($state = $task->closed_at ? 'closed' : ($task->escalated_at ? 'escalated' : 'pending'))
                        @php($vendorName = $locale === 'ar' ? $task->vendor->name_ar : $task->vendor->name_en)
                        @php($lastState = $task->notices->last()?->state)
                        <tr @class(['proc-row', 'is-'.$state])>
                            <td data-label="{{ __('procurement.order_vendor') }}">
                                <div class="proc-who">
                                    <span class="proc-avatar">{{ mb_substr($vendorName ?? '?', 0, 1) }}</span>
                                    <div>
                                        <strong><bdi>{{ $task->order->number }}</bdi></strong>
                                        <span>{{ $vendorName }}</span>
                                    </div>
                                </div>
                            </td>
                            <td data-label="{{ __('dashboard.status') }}">
                                @if($task->closed_at)
                                    <span class="proc-badge is-closed is-{{ $task->reason }}">{{ __('procurement.'.$task->reason) }}</span>
                                @elseif($task->escalated_at)
                                    <strong class="proc-badge is-escalated" role="alert">{{ __('procurement.escalated') }}</strong>
                                @else
                                    <span class="proc-badge is-pending">{{ __('order-workspace.statuses.pending') }}</span>
                                @endif
                                @if($at = $task->closed_at ?? $task->escalated_at)
                                    <small class="proc-time"><x-icon name="calendar" size="12"/><bdi>{{ $at->timezone($zone)->format('Y-m-d H:i') }}</bdi></small>
                                @endif
                            </td>
                            <td data-label="{{ __('procurement.activity') }}">
                                <details class="proc-details">
                                    <summary>
                                        <span class="proc-chip"><x-icon name="bell" size="13"/>{{ __('procurement.reminders') }} · {{ $task->reminders }}</span>
                                        @if($lastState)<span class="proc-state is-{{ $lastState }}">{{ \Illuminate\Support\Facades\Lang::has('procurement.states.'.$lastState) ? __('procurement.states.'.$lastState) : $lastState }}</span>@endif
                                        <x-icon class="proc-caret" name="chevron" size="14"/>
                                    </summary>
                                    <ol class="proc-timeline">
                                        @foreach($task->notices as $notice)
                                            <li>
                                                <div class="proc-tl-head">
                                                    <strong>{{ $notice->sequence ? __('procurement.reminder',['count'=>$notice->sequence]) : __('procurement.new') }}</strong>
                                                    <span class="proc-state is-{{ $notice->state }}">{{ \Illuminate\Support\Facades\Lang::has('procurement.states.'.$notice->state) ? __('procurement.states.'.$notice->state) : $notice->state }}</span>
                                                </div>
                                                <small class="proc-time"><bdi>{{ $notice->created_at->timezone($zone)->format('Y-m-d H:i') }}</bdi></small>
                                                @foreach($notice->attemptsLog as $attempt)
                                                    <div class="proc-attempt">
                                                        <x-icon name="phone" size="12"/>
                                                        <bdi>{{ $attempt->created_at->timezone($zone)->format('Y-m-d H:i') }}</bdi> · WhatsApp ·
                                                        <span class="proc-state is-{{ $attempt->state }}">{{ \Illuminate\Support\Facades\Lang::has('procurement.states.'.$attempt->state) ? __('procurement.states.'.$attempt->state) : $attempt->state }}</span>
                                                        @if($attempt->error)<span class="proc-attempt-error">{{ $attempt->error }}</span>@endif
                                                    </div>
                                                @endforeach
                                                @if($notice->retry_at)<small class="proc-next"><x-icon name="refresh" size="12"/>{{ __('procurement.next') }} <bdi>{{ $notice->retry_at->timezone($zone)->format('Y-m-d H:i') }}</bdi></small>@endif
                                            </li>
                                        @endforeach
                                    </ol>
                                </details>
                            </td>
                            <td data-label="{{ __('procurement.action') }}">
                                @unless($task->closed_at)
                                    <form class="proc-stop" method="post" action="{{ route('admin.orders.reminders.close',$task->id) }}">
                                        @csrf
                                        <select required name="reason" aria-label="{{ __('procurement.close') }}">
                                            <option value="">{{ __('procurement.stop_reason') }}</option>
                                            @foreach(['cancelled','expired','reassigned'] as $reason)
                                                <option value="{{ $reason }}">{{ __('procurement.'.$reason) }}</option>
                                            @endforeach
                                        </select>
                                        <button class="btn btn-small btn-light">{{ __('procurement.close') }}</button>
                                    </form>
                                @else
                                    <span class="proc-muted">—</span>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if($tasks->hasPages())
            <div class="proc-pages">{{ $tasks->links() }}</div>
        @endif
    </section>
</div>
@endsection
