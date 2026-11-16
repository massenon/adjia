@extends(isset($allsettings) ? 'front.layouts.master' : 'errors.layout')
@section('title', __('Trop de requêtes'))
@section('robots', 'noindex,nofollow')
@section('content')
    @include('errors.partials.error', ['code' => '429', 'heading' => __('Trop de requêtes'), 'message' => __('Vous avez envoyé trop de requêtes en peu de temps. Patientez un instant puis réessayez.'), 'showImage' => false])
@endsection
