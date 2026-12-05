@extends('layouts.public')
@section('title', __('site.how_it_works').' '.__('site.mawrid'))

@section('content')
<main id="main">
    @include('home.sections.how-it-works', ['standalone' => true])
</main>
@endsection
