@extends('errors.layout')
@section('title', __('Erreur du serveur'))
@section('robots', 'noindex,nofollow')
@section('content')
    @include('errors.partials.error', ['code' => '500', 'heading' => __('Un problème est survenu'), 'message' => __('Une erreur est survenue de notre côté. Réessayez dans quelques instants ou contactez-nous si le problème persiste.'), 'showImage' => false])
@endsection
