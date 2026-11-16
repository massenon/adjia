@extends('admin.master')
@section('title', $title)
@section('content')
    @include('admin.pages.stock._nav', ['titre' => $title, 'actif' => 'fournisseurs'])

    <div class="bg-style p-3 mb-30">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-end mb-3">
            <form method="get" class="fact-filtres mb-0" role="search" aria-label="Rechercher un fournisseur">
                <div class="tf-field grow"><label for="f-q">Recherche</label><input id="f-q" type="search" name="q" value="{{ $q }}" placeholder="Raison sociale ou contact"></div>
                <div class="tf-field"><label for="f-actif">Statut</label>
                    <select id="f-actif" name="actif"><option value="">Tous</option><option value="1" @selected(request('actif') === '1')>Actifs</option><option value="0" @selected(request('actif') === '0')>Inactifs</option></select></div>
                <button type="submit" class="tf-btn btn-primary">Filtrer</button>
            </form>
            @can('achats-create')<a class="tf-btn btn-primary btn-sm" href="{{ route('admin.stock.fournisseurs.create') }}"><i class="fas fa-plus" aria-hidden="true"></i> Nouveau fournisseur</a>@endcan
        </div>
        <div class="table-responsive">
            <table class="table table-hover fact-table align-middle">
                <caption class="adm-sr-only">Liste des fournisseurs</caption>
                <thead><tr><th scope="col">Fournisseur</th><th scope="col" class="d-none d-md-table-cell">Contact</th><th scope="col" class="d-none d-lg-table-cell">Ville</th><th scope="col" class="fact-num">Articles</th><th scope="col" class="fact-num d-none d-md-table-cell">Bons</th><th scope="col">Statut</th><th scope="col"><span class="adm-sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @forelse ($fournisseurs as $f)
                        <tr>
                            <td><a href="{{ route('admin.stock.fournisseurs.show', $f) }}"><strong>{{ $f->raison_sociale }}</strong></a></td>
                            <td class="d-none d-md-table-cell">{{ $f->contact ?: '—' }}@if ($f->telephone || $f->whatsapp)<div class="small text-muted">{{ $f->whatsapp ?: $f->telephone }}</div>@endif</td>
                            <td class="d-none d-lg-table-cell">{{ $f->ville ?: '—' }}</td>
                            <td class="fact-num">{{ $f->articles_count }}</td>
                            <td class="fact-num d-none d-md-table-cell">{{ $f->bons_commande_count }}</td>
                            <td><span class="adm-badge {{ $f->actif ? 'adm-badge--success' : 'adm-badge--muted' }}">{{ $f->actif ? 'Actif' : 'Inactif' }}</span></td>
                            <td class="text-end"><a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.stock.fournisseurs.show', $f) }}">Ouvrir<span class="adm-sr-only"> {{ $f->raison_sociale }}</span></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="fact-vide">Aucun fournisseur. @can('achats-create')<a href="{{ route('admin.stock.fournisseurs.create') }}">Ajouter le premier</a>@endcan</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $fournisseurs->links('pagination::bootstrap-4') }}
    </div>
@endsection
