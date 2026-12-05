@extends('layouts.public')
@section('title', __('site.features').' '.__('site.mawrid'))

@section('content')
<main id="main">
    @include('home.sections.features', ['standalone' => true])
</main>
@endsection
