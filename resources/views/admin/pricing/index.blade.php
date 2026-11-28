@extends('layouts.admin')
@section('title', __('Public pricing'))
@section('content')
<div class="page-heading">
    <div>
        <h1>{{ __('Public pricing') }}</h1>
        <p>{{ __('Manage the plans and add-ons shown on the public website. Subscription billing is managed separately.') }}</p>
    </div>
    <a href="{{ route('pricing') }}" class="btn btn-light">{{ __('View full pricing') }}</a>
</div>

@foreach([['plans', __('Pricing plans'), $plans], ['add-ons', __('Optional add-ons'), $addOns]] as [$section, $label, $entries])
    <section class="panel">
        <div class="panel-heading">
            <h2>{{ $label }}</h2>
            <a href="{{ route('admin.pricing.'.$section.'.create') }}" class="btn btn-primary btn-small">{{ $section === 'plans' ? __('Add plan') : __('Add add-on') }}</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Price in SAR') }}</th><th>{{ __('Status') }}</th><th>{{ __('Actions') }}</th></tr></thead>
                <tbody>
                    @forelse($entries as $entry)
                        <tr>
                            <td>{{ app()->isLocale('ar') ? $entry->name_ar : $entry->name_en }}</td>
                            <td>
                                @if($entry->price === null)
                                    {{ __('Custom quotation') }}
                                @else
                                    <x-localized-number :value="$entry->price"/>
                                @endif
                            </td>
                            <td><span class="pill {{ $entry->published ? 'approved' : 'rejected' }}">{{ $entry->published ? __('Published') : __('Disabled') }}</span></td>
                            <td><a href="{{ route('admin.pricing.'.$section.'.edit', $entry) }}" class="btn btn-light btn-small">{{ __('Edit') }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4">{{ __('No entries yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $entries->withQueryString()->links() }}
    </section>
@endforeach
@endsection
