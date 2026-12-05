@extends('layouts.admin')
@section('title', $pendingSuppliers ? __('supplier-requests.pending_requests') : __('dashboard.website_inquiries'))
@section('content')
<div class="page-heading">
    <h2>{{ $pendingSuppliers ? __('supplier-requests.pending_requests') : __('dashboard.website_inquiries') }}</h2>
</div>
<nav class="flex gap" aria-label="{{ __('dashboard.website_inquiries') }}" style="margin-block-end: 16px">
    <a @class(['btn', 'btn-primary' => ! $pendingSuppliers, 'btn-light' => $pendingSuppliers]) href="{{ route('admin.homepage.inquiries') }}" @unless($pendingSuppliers) aria-current="page" @endunless>{{ __('supplier-requests.all_inquiries') }}</a>
    <a @class(['btn', 'btn-primary' => $pendingSuppliers, 'btn-light' => ! $pendingSuppliers]) href="{{ route('admin.homepage.inquiries', ['view' => 'supplier-requests']) }}" @if($pendingSuppliers) aria-current="page" @endif>{{ __('supplier-requests.pending_requests') }}</a>
</nav>
<div class="form-stack">
    @forelse($inquiries as $inquiry)
        <article class="panel" style="padding: 24px">
            <h2>{{ __(App\Services\HomepageContent::INQUIRIES[$inquiry->type]) }} · {{ $inquiry->company ?: $inquiry->name }}</h2>
            <p>{{ $inquiry->created_at }}</p>
            <p>{{ $inquiry->name }} · <a href="mailto:{{ $inquiry->email }}">{{ $inquiry->email }}</a> @if($inquiry->phone) · <bdi>{{ $inquiry->phone }}</bdi>@endif</p>
            @if($inquiry->business_type)<p>{{ __('dashboard.business_type') }} {{ $inquiry->business_type }}</p>@endif
            @if($inquiry->employees)<p>{{ __('dashboard.number_of_employees') }} {{ $inquiry->employees }}</p>@endif
            <p style="white-space: pre-wrap; overflow-wrap: anywhere">{{ $inquiry->message }}</p>
            <form method="POST" action="{{ route('admin.homepage.inquiries.update', ['inquiry' => $inquiry->id] + ($pendingSuppliers ? ['view' => 'supplier-requests'] : [])) }}" class="flex gap">
                @csrf
                @method('PATCH')
                <select name="status" aria-label="{{ __('dashboard.status') }}">
                    @foreach(App\Services\HomepageContent::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected($inquiry->status === $value)>{{ __($label) }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary" type="submit">{{ __('dashboard.update_status') }}</button>
            </form>
        </article>
    @empty
        <p>{{ $pendingSuppliers ? __('supplier-requests.no_pending_requests') : __('dashboard.no_website_inquiries_yet') }}</p>
    @endforelse
</div>
{{ $inquiries->links() }}
@endsection
