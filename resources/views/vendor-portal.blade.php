@extends('layouts.app', ['accountArea' => 'vendor'])
@section('title', __('vendors.portal'))
@section('content')
<h1>{{ __('vendors.portal') }}</h1>
<p>{{ app()->getLocale() === 'ar' ? $vendor->name_ar : $vendor->name_en }}</p>
<p>{{ __('vendors.role_'.$vendorRole) }}</p>
@endsection
