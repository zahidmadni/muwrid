@extends('layouts.admin')
@section('title', $article->exists ? __('dashboard.edit_help_article') : __('dashboard.add_question'))
@section('content')
<div class="page-heading"><div><a href="{{ route('admin.help.edit') }}" class="text-link">{{ __('dashboard.help_support') }}</a><h2>{{ $article->exists ? __('dashboard.edit_help_article') : __('dashboard.add_question') }}</h2></div></div>
<form method="POST" action="{{ $article->exists ? route('admin.help.articles.update', $article) : route('admin.help.articles.store') }}" class="panel panel-body form-stack">
    @csrf
    @if($article->exists) @method('PUT') @endif
    <div class="form-grid">
        <label>{{ __('dashboard.help_topic') }}
            <select name="help_topic_id">
                <option value="">{{ __('dashboard.no_topic') }}</option>
                @foreach($topics as $topic)
                    <option value="{{ $topic->id }}" @selected((string) old('help_topic_id', $article->help_topic_id) === (string) $topic->id)>{{ $topic->{'label_'.app()->getLocale()} }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('dashboard.display_order') }}<input name="position" type="number" min="0" max="999" value="{{ old('position', $article->position) }}" required></label>
        <label>{{ __('dashboard.english_title') }}<input name="title_en" value="{{ old('title_en', $article->title_en) }}" maxlength="180" required></label>
        <label>{{ __('dashboard.arabic_title') }}<input name="title_ar" value="{{ old('title_ar', $article->title_ar) }}" dir="rtl" maxlength="180" required></label>
        <label>{{ __('dashboard.english_text') }}<textarea name="text_en" rows="5" maxlength="1500">{{ old('text_en', $article->text_en) }}</textarea></label>
        <label>{{ __('dashboard.arabic_text') }}<textarea name="text_ar" dir="rtl" rows="5" maxlength="1500">{{ old('text_ar', $article->text_ar) }}</textarea></label>
    </div>
    <input name="published" type="hidden" value="0">
    <label class="checkbox-label"><input name="published" type="checkbox" value="1" @checked(old('published', $article->published))> {{ __('dashboard.published') }}</label>
    <div><button class="btn btn-primary" type="submit">{{ __('dashboard.save_changes') }}</button></div>
</form>
@if($article->exists)
    @include('admin.help.delete', [
        'url' => route('admin.help.articles.destroy', $article),
        'description' => __('dashboard.deleting_removes_this_question_from_help_and_the_website_faq'),
    ])
@endif
@endsection
