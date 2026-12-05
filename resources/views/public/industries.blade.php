@extends('layouts.public')
@section('title', (isset($guides) ? reset($guides)[app()->getLocale()]['label'] : __('site.industries')).' '.__('site.mawrid'))

@section('content')
<main id="main">
    @include('home.sections.industries', ['standalone' => true])
    @isset($industry)
        <x-industry-contact :industry="$industry" :industry-label="$industryLabel" :employee-ranges="$employeeRanges" :branch-ranges="$branchRanges"/>
    @endisset
</main>
@endsection
