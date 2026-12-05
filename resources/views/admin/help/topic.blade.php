@extends('layouts.admin')
@section('title', $topic->exists ? __('dashboard.edit_help_topic') : __('dashboard.add_topic'))
@section('content')
<div class="page-heading"><div><a href="{{ route('admin.help.edit') }}" class="text-link">{{ __('dashboard.help_support') }}</a><h2>{{ $topic->exists ? __('dashboard.edit_help_topic') : __('dashboard.add_topic') }}</h2></div></div>
<form method="POST" action="{{ $topic->exists ? route('admin.help.topics.update', $topic) : route('admin.help.topics.store') }}" class="panel panel-body form-stack">
    @csrf
    @if($topic->exists) @method('PUT') @endif
    <div class="form-grid">
        @unless($topic->exists)
            <label>{{ __('dashboard.topic_code') }}<input name="code" value="{{ old('code') }}" dir="ltr" maxlength="48" placeholder="billing" required></label>
        @endunless
        <label>{{ __('dashboard.english_title') }}<input name="label_en" value="{{ old('label_en', $topic->label_en) }}" maxlength="100" required></label>
        <label>{{ __('dashboard.arabic_title') }}<input name="label_ar" value="{{ old('label_ar', $topic->label_ar) }}" dir="rtl" maxlength="100" required></label>
        <label>{{ __('dashboard.display_order') }}<input name="position" type="number" min="0" max="999" value="{{ old('position', $topic->position) }}" required></label>
    </div>
    <input name="published" type="hidden" value="0">
    <label class="checkbox-label"><input name="published" type="checkbox" value="1" @checked(old('published', $topic->published))> {{ __('dashboard.published') }}</label>
    <div><button class="btn btn-primary" type="submit">{{ __('dashboard.save_changes') }}</button></div>
</form>
@if($topic->exists)
    @include('admin.help.delete', [
        'url' => route('admin.help.topics.destroy', $topic),
        'description' => __('dashboard.articles_in_a_deleted_topic_stay_in_the_editor_and_are_hidden_from_the_website_until_reassigned'),
    ])
@endif
@endsection
