@extends('layouts.admin')
@section('title', __('dashboard.help_support'))
@section('content')
<div class="page-heading">
    <div><h2>{{ __('dashboard.help_support') }}</h2></div>
    <a class="btn btn-light" href="{{ route('help') }}">{{ __('dashboard.view_help_page') }}</a>
</div>

<form method="POST" enctype="multipart/form-data" action="{{ route('admin.help.update') }}" class="panel panel-body form-stack">
    @csrf
    @method('PUT')
    <h2 class="admin-form-title">{{ __('dashboard.help_banner') }}</h2>
    <div class="form-grid">
        @foreach(['en', 'ar'] as $language)
            <label>{{ $language === 'ar' ? __('dashboard.arabic_title') : __('dashboard.english_title') }}
                <input name="heading_{{ $language }}" value="{{ old('heading_'.$language, $page->{'heading_'.$language}) }}"
                    dir="{{ $language === 'ar' ? 'rtl' : 'ltr' }}" maxlength="180" required>
            </label>
            <label>{{ $language === 'ar' ? __('dashboard.arabic_text') : __('dashboard.english_text') }}
                <textarea name="intro_{{ $language }}" dir="{{ $language === 'ar' ? 'rtl' : 'ltr' }}" maxlength="500" required>{{ old('intro_'.$language, $page->{'intro_'.$language}) }}</textarea>
            </label>
        @endforeach
    </div>
    <label>{{ __('dashboard.banner_image') }}<input name="image" type="file" accept="image/jpeg,image/png,image/webp"></label>
    @if($page->image)
        <label class="checkbox-label"><input name="remove_image" type="checkbox" value="1" @checked(old('remove_image'))> {{ __('dashboard.restore_the_default_image') }}</label>
    @endif
    <div><button class="btn btn-primary" type="submit">{{ __('dashboard.save_changes') }}</button></div>
</form>

@foreach([['topics', $topics, __('dashboard.help_topics'), __('dashboard.add_topic')], ['articles', $articles, __('dashboard.frequently_asked_questions'), __('dashboard.add_question')]] as [$kind, $entries, $heading, $create])
    <section class="panel">
        <div class="panel-heading">
            <h2>{{ $heading }}</h2>
            <a class="btn btn-primary btn-small" href="{{ route('admin.help.'.$kind.'.create') }}">{{ $create }}</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>{{ __('dashboard.name') }}</th><th>{{ __('dashboard.status') }}</th><th>{{ __('dashboard.display_order') }}</th><th>{{ __('dashboard.actions') }}</th></tr></thead>
                <tbody>
                    @forelse($entries as $entry)
                        @php
                            $locale = app()->getLocale();
                            $visible = $entry->published && ($kind === 'topics' || $entry->topic?->published);
                        @endphp
                        <tr>
                            <td>
                                {{ $entry->{($kind === 'topics' ? 'label_' : 'title_').$locale} }}
                                @if($kind === 'articles')<small class="muted">{{ $entry->topic?->{'label_'.$locale} ?? __('dashboard.no_topic') }}</small>@endif
                            </td>
                            <td><span class="pill {{ $visible ? 'approved' : 'rejected' }}">{{ $visible ? __('dashboard.published') : __('dashboard.disabled') }}</span></td>
                            <td>{{ $entry->position }}</td>
                            <td><a href="{{ route('admin.help.'.$kind.'.edit', $entry) }}" class="btn btn-light btn-small">{{ __('dashboard.edit') }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4">{{ __('dashboard.no_entries_yet') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $entries->withQueryString()->links() }}
    </section>
@endforeach
@endsection
