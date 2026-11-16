@extends(isset($allsettings) ? 'front.layouts.master' : 'errors.layout')
@section('title', __('Accès non autorisé'))
@section('robots', 'noindex,nofollow')
@section('content')
    @include('errors.partials.error', ['code' => '401', 'heading' => __('Connexion requise'), 'message' => __('Vous devez être connecté pour accéder à cette page.'), 'showImage' => false])
@endsection
