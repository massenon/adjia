@extends('admin.master', ['menu' => 'marketing', 'submenu' => 'devis'])
@section('title', $title)
@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="breadcrumb__content">
                <div class="breadcrumb__content__left">
                    <div class="breadcrumb__title"><h2>Demandes de devis</h2></div>
                </div>
                <div class="breadcrumb__content__right">
                    <nav aria-label="breadcrumb">
                        <ul class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Accueil</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Demandes de devis</li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-style p-3 mb-30">
        <p class="text-muted">Demandes reçues par la fenêtre « Demander un devis gratuit » du site. Chaque demande crée aussi un client, une opportunité « Devis » et une relance dans le CRM.</p>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Client</th>
                        <th scope="col">Service</th>
                        <th scope="col">Détails</th>
                        <th scope="col">Pièce jointe</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($demandes as $d)
                        <tr>
                            <td class="text-nowrap">{{ $d->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                @if ($d->client)
                                    <strong>{{ $d->client->nom }}</strong><br>
                                    <span class="text-muted small">{{ $d->client->telephone }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ \App\Support\Quote\QuoteServices::label($d->service) }}@if ($d->produit)<br><span class="small text-muted">{{ $d->produit }}</span>@endif</td>
                            <td class="small">@if ($d->dimensions)Dimensions / quantité : {{ $d->dimensions }}<br>@endif{{ \Illuminate\Support\Str::limit((string) $d->message, 160) }}</td>
                            <td>
                                @if ($d->fichier_chemin)
                                    <a href="{{ route('admin.devis.fichier', $d) }}" class="btn btn-sm btn-outline-primary">Télécharger {{ $d->fichier_nom }}</a>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">Aucune demande de devis pour le moment.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $demandes->links() }}</div>
    </div>
@endsection
