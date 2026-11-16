@yield('content')

--
{!! $brand->name !!}
@if ($brand->address){!! $brand->address !!}
@endif
@if ($brand->phone)Téléphone : {!! $brand->phone !!}
@endif
@if ($brand->whatsappUrl())WhatsApp : {!! $brand->whatsappUrl() !!}
@endif
@if ($brand->email){!! $brand->email !!}
@endif
@if ($unsubscribeUrl)

Vous recevez ce message car vous avez accepté d'être contacté par {!! $brand->name !!}.
Me désinscrire : {!! $unsubscribeUrl !!}
@else

Message de service lié à votre commande ou à votre demande.
@endif
