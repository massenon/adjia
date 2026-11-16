@extends(isset($allsettings) ? 'front.layouts.master' : 'errors.layout')
@section('title', __('Accès refusé'))
@section('robots', 'noindex,nofollow')
@section('content')
    @include('errors.partials.error', ['code' => '403', 'heading' => __('Accès refusé'), 'message' => __('Vous n’avez pas l’autorisation d’accéder à cette page.'), 'showImage' => false])
@endsection
