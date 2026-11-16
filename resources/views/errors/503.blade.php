@extends('errors.layout')
@section('title', __('Site en maintenance'))
@section('robots', 'noindex,nofollow')
@section('content')
    @include('errors.partials.error', ['code' => '503', 'heading' => __('Nous revenons très vite'), 'message' => __('Le site est temporairement en maintenance. Merci de votre patience, revenez dans quelques instants.'), 'showImage' => false])
@endsection
