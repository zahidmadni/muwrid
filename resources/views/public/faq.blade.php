@extends('layouts.public')
@section('title', __('site.frequently_asked_questions').' '.__('site.mawrid'))

@section('content')
<main id="main">
    @include('home.sections.faq', ['standalone' => true])
</main>
@endsection
