@extends('layouts.admin')
@section('title', $topic->exists ? __('Edit help topic') : __('Add topic'))
@section('content')
<div class="page-heading"><div><a href="{{ route('admin.help.edit') }}" class="text-link">{{ __('Help & Support') }}</a><h1>{{ $topic->exists ? __('Edit help topic') : __('Add topic') }}</h1></div></div>
<form method="POST" action="{{ $topic->exists ? route('admin.help.topics.update', $topic) : route('admin.help.topics.store') }}" class="panel panel-body form-stack">
    @csrf
    @if($topic->exists) @method('PUT') @endif
    <div class="form-grid">
        @unless($topic->exists)
            <label>{{ __('Topic code') }}<input name="code" value="{{ old('code') }}" dir="ltr" maxlength="48" placeholder="billing" required></label>
        @endunless
        <label>{{ __('English title') }}<input name="label_en" value="{{ old('label_en', $topic->label_en) }}" maxlength="100" required></label>
        <label>{{ __('Arabic title') }}<input name="label_ar" value="{{ old('label_ar', $topic->label_ar) }}" dir="rtl" maxlength="100" required></label>
        <label>{{ __('Display order') }}<input name="position" type="number" min="0" max="999" value="{{ old('position', $topic->position) }}" required></label>
    </div>
    <input name="published" type="hidden" value="0">
    <label class="checkbox-label"><input name="published" type="checkbox" value="1" @checked(old('published', $topic->published))> {{ __('Published') }}</label>
    <div><button class="btn btn-primary" type="submit">{{ __('Save changes') }}</button></div>
</form>
@if($topic->exists)
    @include('admin.help.delete', [
        'url' => route('admin.help.topics.destroy', $topic),
        'description' => __('Articles in a deleted topic stay in the editor and are hidden from the website until reassigned.'),
    ])
@endif
@endsection
