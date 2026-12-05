@extends('layouts.public')
@section('title', __(App\Services\HomepageContent::INQUIRIES[$inquiry]).' '.__('site.mawrid'))

@section('content')
<main id="main">
    @include('home.sections.contact', ['standalone' => true])
</main>
@endsection
