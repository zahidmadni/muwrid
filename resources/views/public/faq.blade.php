@extends('layouts.public')
@section('title', __('Frequently asked questions').' '.__('· Mawrid'))

@section('content')
<main id="main">
    @include('home.sections.faq', ['standalone' => true])
</main>
@endsection
