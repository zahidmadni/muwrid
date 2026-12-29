@extends('layouts.admin')
@section('title', __('payments.title'))
@section('content')
<div class="page-heading">
    <div>
        <div class="eyebrow">{{ __('dashboard.settings') }}</div>
        <h2>{{ __('payments.title') }}</h2>
        <p>{{ __('payments.subtitle') }}</p>
    </div>
</div>
<form class="panel" method="POST" action="{{ route('admin.settings.payment-methods.update') }}">
    @csrf @method('PUT')
    <div class="table-wrap">
        <table>
            <thead><tr><th>{{ __('payments.default') }}</th><th>{{ __('payments.gateway') }}</th><th>{{ __('payments.keys') }}</th><th>{{ __('payments.installments') }}</th></tr></thead>
            <tbody>
            @foreach($methods as $method)
                <tr>
                    <td><input type="radio" style="width:20px;height:20px;min-height:0;margin:0" id="payment-{{ $method->code }}" name="default" value="{{ $method->code }}" @checked($method->is_default) @disabled($live && ! $method->configured)></td>
                    <td><label for="payment-{{ $method->code }}"><strong>{{ $method->name() }}</strong></label></td>
                    <td><span class="pill {{ $method->configured ? 'approved' : 'neutral' }}">{{ __($method->configured ? 'payments.ready' : 'payments.missing_keys') }}</span></td>
                    <td>@forelse($method->installments as $option)<input type="hidden" name="installments[{{ $method->code }}][{{ $option }}]" value="0"><label style="display:inline-flex;flex-direction:row;align-items:center;gap:8px;margin-inline-end:18px"><input type="checkbox" style="width:18px;height:18px;min-height:0;margin:0" name="installments[{{ $method->code }}][{{ $option }}]" value="1" @checked($method->$option)>{{ __('payments.'.$option) }}</label>@empty<span class="muted">—</span>@endforelse</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="panel-body">
        @error('default')<p class="field-error" role="alert">{{ $message }}</p>@enderror
        <p class="form-hint" style="margin-bottom:16px">{{ __('payments.keys_hint') }} {{ __('payments.installments_hint') }}</p>
        <button class="btn btn-primary"><x-icon name="check" size="16"/>{{ __('payments.save') }}</button>
    </div>
</form>
@endsection
