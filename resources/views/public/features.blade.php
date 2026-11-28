@extends('layouts.public')
@section('title', __('Features').' '.__('· Mawrid'))

@section('content')
<main id="main">
    @include('home.sections.features', ['standalone' => true])
</main>
@endsection
