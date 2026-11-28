@extends('layouts.admin')
@section('title', $article->exists ? __('Edit help article') : __('Add question'))
@section('content')
<div class="page-heading"><div><a href="{{ route('admin.help.edit') }}" class="text-link">{{ __('Help & Support') }}</a><h1>{{ $article->exists ? __('Edit help article') : __('Add question') }}</h1></div></div>
<form method="POST" action="{{ $article->exists ? route('admin.help.articles.update', $article) : route('admin.help.articles.store') }}" class="panel panel-body form-stack">
    @csrf
    @if($article->exists) @method('PUT') @endif
    <div class="form-grid">
        <label>{{ __('Help topic') }}
            <select name="help_topic_id">
                <option value="">{{ __('No topic') }}</option>
                @foreach($topics as $topic)
                    <option value="{{ $topic->id }}" @selected((string) old('help_topic_id', $article->help_topic_id) === (string) $topic->id)>{{ $topic->{'label_'.app()->getLocale()} }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('Display order') }}<input name="position" type="number" min="0" max="999" value="{{ old('position', $article->position) }}" required></label>
        <label>{{ __('English title') }}<input name="title_en" value="{{ old('title_en', $article->title_en) }}" maxlength="180" required></label>
        <label>{{ __('Arabic title') }}<input name="title_ar" value="{{ old('title_ar', $article->title_ar) }}" dir="rtl" maxlength="180" required></label>
        <label>{{ __('English text') }}<textarea name="text_en" rows="5" maxlength="1500">{{ old('text_en', $article->text_en) }}</textarea></label>
        <label>{{ __('Arabic text') }}<textarea name="text_ar" dir="rtl" rows="5" maxlength="1500">{{ old('text_ar', $article->text_ar) }}</textarea></label>
    </div>
    <input name="published" type="hidden" value="0">
    <label class="checkbox-label"><input name="published" type="checkbox" value="1" @checked(old('published', $article->published))> {{ __('Published') }}</label>
    <div><button class="btn btn-primary" type="submit">{{ __('Save changes') }}</button></div>
</form>
@if($article->exists)
    @include('admin.help.delete', [
        'url' => route('admin.help.articles.destroy', $article),
        'description' => __('Deleting removes this question from Help and the website FAQ.'),
    ])
@endif
@endsection
