@extends('layouts.admin')
@section('title', __('Website inquiries'))
@section('content')
<div class="page-heading"><h1>{{ __('Website inquiries') }}</h1></div>
<div class="form-stack">
    @forelse($inquiries as $inquiry)
        <article class="panel" style="padding: 24px">
            <h2>{{ __(App\Services\HomepageContent::INQUIRIES[$inquiry->type]) }} · {{ $inquiry->company ?: $inquiry->name }}</h2>
            <p>{{ $inquiry->created_at }}</p>
            <p>{{ $inquiry->name }} · <a href="mailto:{{ $inquiry->email }}">{{ $inquiry->email }}</a> @if($inquiry->phone) · <bdi>{{ $inquiry->phone }}</bdi>@endif</p>
            @if($inquiry->business_type)<p>{{ __('Business type') }} {{ $inquiry->business_type }}</p>@endif
            @if($inquiry->employees)<p>{{ __('Number of employees') }} {{ $inquiry->employees }}</p>@endif
            <p style="white-space: pre-wrap; overflow-wrap: anywhere">{{ $inquiry->message }}</p>
            <form method="POST" action="{{ route('admin.homepage.inquiries.update', $inquiry->id) }}" class="flex gap">
                @csrf
                @method('PATCH')
                <select name="status" aria-label="{{ __('Status') }}">
                    @foreach(App\Services\HomepageContent::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected($inquiry->status === $value)>{{ __($label) }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary" type="submit">{{ __('Update status') }}</button>
            </form>
        </article>
    @empty
        <p>{{ __('No website inquiries yet.') }}</p>
    @endforelse
</div>
{{ $inquiries->links() }}
@endsection
