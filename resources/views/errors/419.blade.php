@extends(isset($allsettings) ? 'front.layouts.master' : 'errors.layout')
@section('title', __('Session expirée'))
@section('robots', 'noindex,nofollow')
@section('content')
    @include('errors.partials.error', ['code' => '419', 'heading' => __('Votre session a expiré'), 'message' => __('Pour votre sécurité, la page a expiré. Actualisez-la puis réessayez.'), 'showImage' => false])
@endsection
