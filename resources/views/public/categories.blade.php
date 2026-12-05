@extends('layouts.public')
@section('title', __('site.products_services').' '.__('site.mawrid'))

@section('content')
<main id="main">
    @include('home.sections.categories')
    @include('home.sections.custom-sourcing')
</main>
@endsection
