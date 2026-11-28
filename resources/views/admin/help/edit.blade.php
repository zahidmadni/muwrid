@extends('layouts.admin')
@section('title', __('Help & Support'))
@section('content')
<div class="page-heading">
    <div><h1>{{ __('Help & Support') }}</h1></div>
    <a class="btn btn-light" href="{{ route('help') }}">{{ __('View help page') }}</a>
</div>

<form method="POST" enctype="multipart/form-data" action="{{ route('admin.help.update') }}" class="panel panel-body form-stack">
    @csrf
    @method('PUT')
    <h2 class="admin-form-title">{{ __('Help banner') }}</h2>
    <div class="form-grid">
        @foreach(['en', 'ar'] as $language)
            <label>{{ $language === 'ar' ? __('Arabic title') : __('English title') }}
                <input name="heading_{{ $language }}" value="{{ old('heading_'.$language, $page->{'heading_'.$language}) }}"
                    dir="{{ $language === 'ar' ? 'rtl' : 'ltr' }}" maxlength="180" required>
            </label>
            <label>{{ $language === 'ar' ? __('Arabic text') : __('English text') }}
                <textarea name="intro_{{ $language }}" dir="{{ $language === 'ar' ? 'rtl' : 'ltr' }}" maxlength="500" required>{{ old('intro_'.$language, $page->{'intro_'.$language}) }}</textarea>
            </label>
        @endforeach
    </div>
    <label>{{ __('Banner image') }}<input name="image" type="file" accept="image/jpeg,image/png,image/webp"></label>
    @if($page->image)
        <label class="checkbox-label"><input name="remove_image" type="checkbox" value="1" @checked(old('remove_image'))> {{ __('Restore the default image') }}</label>
    @endif
    <div><button class="btn btn-primary" type="submit">{{ __('Save changes') }}</button></div>
</form>

@foreach([['topics', $topics, __('Help topics'), __('Add topic')], ['articles', $articles, __('Frequently asked questions'), __('Add question')]] as [$kind, $entries, $heading, $create])
    <section class="panel">
        <div class="panel-heading">
            <h2>{{ $heading }}</h2>
            <a class="btn btn-primary btn-small" href="{{ route('admin.help.'.$kind.'.create') }}">{{ $create }}</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Status') }}</th><th>{{ __('Display order') }}</th><th>{{ __('Actions') }}</th></tr></thead>
                <tbody>
                    @forelse($entries as $entry)
                        @php
                            $locale = app()->getLocale();
                            $visible = $entry->published && ($kind === 'topics' || $entry->topic?->published);
                        @endphp
                        <tr>
                            <td>
                                {{ $entry->{($kind === 'topics' ? 'label_' : 'title_').$locale} }}
                                @if($kind === 'articles')<small class="muted">{{ $entry->topic?->{'label_'.$locale} ?? __('No topic') }}</small>@endif
                            </td>
                            <td><span class="pill {{ $visible ? 'approved' : 'rejected' }}">{{ $visible ? __('Published') : __('Disabled') }}</span></td>
                            <td>{{ $entry->position }}</td>
                            <td><a href="{{ route('admin.help.'.$kind.'.edit', $entry) }}" class="btn btn-light btn-small">{{ __('Edit') }}</a></td>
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
