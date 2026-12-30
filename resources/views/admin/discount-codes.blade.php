@extends('layouts.admin')
@section('title', __('payments.codes'))
@section('content')
<div class="page-heading">
    <div>
        <div class="eyebrow">{{ __('dashboard.settings') }}</div>
        <h2>{{ __('payments.codes') }}</h2>
        <p>{{ __('payments.codes_text') }}</p>
    </div>
</div>
<section class="panel panel-body" style="margin-bottom:22px">
    <h3 class="admin-form-title">{{ __('payments.code_new') }}</h3>
    <form method="POST" action="{{ route('admin.settings.discount-codes.store') }}" class="form-stack">@csrf
        <div class="form-grid">
            <label>{{ __('payments.code') }}<input name="code" dir="ltr" minlength="3" maxlength="30" autocomplete="off" placeholder="SAVE20" value="{{ old('code') }}" required>@error('code')<span class="field-error" role="alert">{{ $message }}</span>@enderror</label>
            <label>{{ __('payments.code_percent') }}<input type="number" name="percent" dir="ltr" min="1" max="99" step="1" value="{{ old('percent') }}" required>@error('percent')<span class="field-error" role="alert">{{ $message }}</span>@enderror</label>
            <label>{{ __('payments.code_max_uses') }}<input type="number" name="max_uses" dir="ltr" min="1" step="1" value="{{ old('max_uses') }}"><small>{{ __('payments.code_no_limit') }}</small>@error('max_uses')<span class="field-error" role="alert">{{ $message }}</span>@enderror</label>
            <label>{{ __('payments.code_expires') }}<input type="date" name="expires_on" min="{{ now()->toDateString() }}" value="{{ old('expires_on') }}"><small>{{ __('payments.code_no_limit') }}</small>@error('expires_on')<span class="field-error" role="alert">{{ $message }}</span>@enderror</label>
        </div>
        <div><button class="btn btn-primary"><x-icon name="plus" size="16"/>{{ __('payments.code_create') }}</button></div>
    </form>
</section>
<section class="panel">
    <div class="table-wrap">
        <table>
            <thead><tr><th>{{ __('payments.code') }}</th><th>{{ __('payments.discount') }}</th><th>{{ __('payments.code_uses') }}</th><th>{{ __('payments.code_expires') }}</th><th>{{ __('payments.code_status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse($codes as $code)
                @php($status = ! $code->active ? 'off' : ($code->isExpired() ? 'expired' : ($code->max_uses !== null && $code->uses >= $code->max_uses ? 'full' : 'on')))
                <tr>
                    <td><strong><bdi>{{ $code->code }}</bdi></strong></td>
                    <td>{{ $code->percent }}%</td>
                    <td><bdi>{{ $code->uses }}@if($code->max_uses !== null) / {{ $code->max_uses }}@endif</bdi></td>
                    <td>{{ $code->expires_on?->translatedFormat('d M Y') ?? '—' }}</td>
                    <td><span class="pill {{ $status === 'on' ? 'approved' : 'neutral' }}">{{ __('payments.code_status_'.$status) }}</span></td>
                    <td><form method="POST" action="{{ route('admin.settings.discount-codes.update', $code) }}">@csrf @method('PATCH')<input type="hidden" name="active" value="{{ $code->active ? 0 : 1 }}"><button class="btn btn-light">{{ __($code->active ? 'payments.code_turn_off' : 'payments.code_turn_on') }}</button></form></td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">{{ __('payments.codes_empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $codes->links() }}
</section>
@endsection
