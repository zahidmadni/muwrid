@extends('layouts.public')
@section('title', __('How It Works').' '.__('· Mawrid'))

@section('content')
<main id="main">
    @include('home.sections.how-it-works', ['standalone' => true])
</main>
@endsection
