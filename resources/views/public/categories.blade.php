@extends('layouts.public')
@section('title', __('Products & Services').' '.__('· Mawrid'))

@section('content')
<main id="main">
    @include('home.sections.categories')
    @include('home.sections.custom-sourcing')
</main>
@endsection
