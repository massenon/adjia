@extends(isset($allsettings) ? 'front.layouts.master' : 'errors.layout')
@section('title', __('Page introuvable'))
@section('robots', 'noindex,nofollow')
@section('content')
    @include('errors.partials.error', ['code' => '404', 'heading' => __('Cette page est introuvable'), 'message' => __('La page demandée n’existe plus ou le lien est incorrect. Retournez à l’accueil ou parcourez nos produits.'), 'showImage' => true])
@endsection
