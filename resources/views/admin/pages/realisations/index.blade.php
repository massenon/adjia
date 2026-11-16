@extends('admin.master', ['menu' => 'contenu', 'submenu' => 'realisations'])
@section('title', $title)
@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="breadcrumb__content">
                <div class="breadcrumb__content__left">
                    <div class="breadcrumb__title"><h2>Réalisations</h2></div>
                </div>
                <div class="breadcrumb__content__right">
                    <nav aria-label="breadcrumb">
                        <ul class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Accueil</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Réalisations</li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-style p-3 mb-30">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <p class="text-muted mb-0">Seules les réalisations publiées apparaissent sur la page /nos-realisations. Une vidéo avec citation ou nom de client s’affiche comme témoignage vidéo ; laissez ces champs vides tant que le client n’a rien validé.</p>
            @can('cms-create')
                <a href="{{ route('admin.realisations.create') }}" class="btn btn-primary">Nouvelle réalisation</a>
            @endcan
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Ordre</th>
                        <th scope="col">Aperçu</th>
                        <th scope="col">Réalisation</th>
                        <th scope="col">Type</th>
                        <th scope="col">Catégorie</th>
                        <th scope="col">Témoignage</th>
                        <th scope="col">Statut</th>
                        <th scope="col" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($realisations as $r)
                        <tr>
                            <td class="text-nowrap">
                                {{ $r->ordre }}
                                @can('cms-edit')
                                    <form method="post" action="{{ route('admin.realisations.ordre', [$r, 'haut']) }}" class="d-inline">@csrf<button type="submit" class="btn btn-sm btn-outline-secondary" aria-label="Monter {{ $r->titre }}" title="Monter" @disabled($loop->first)>&uarr;</button></form>
                                    <form method="post" action="{{ route('admin.realisations.ordre', [$r, 'bas']) }}" class="d-inline">@csrf<button type="submit" class="btn btn-sm btn-outline-secondary" aria-label="Descendre {{ $r->titre }}" title="Descendre" @disabled($loop->last)>&darr;</button></form>
                                @endcan
                            </td>
                            <td>
                                @if ($r->cheminImage())
                                    <img src="{{ asset($r->cheminImage()) }}" alt="Aperçu : {{ $r->titre }}" title="{{ $r->titre }}" width="48" height="64" loading="lazy" style="object-fit:cover;border-radius:4px">
                                @else
                                    <span class="text-muted small">Sans affiche</span>
                                @endif
                            </td>
                            <td><strong>{{ $r->titre }}</strong><br><span class="text-muted small">{{ $r->slug }}</span></td>
                            <td>{{ \App\Models\Realisation::TYPES[$r->type] ?? $r->type }}</td>
                            <td>{{ $r->libelleCategorie() }}</td>
                            <td>{{ $r->aTemoignage() ? 'Oui' : 'Non' }}</td>
                            <td><span class="badge {{ $r->publie ? 'bg-success' : 'bg-secondary' }}">{{ $r->publie ? 'Publiée' : 'Masquée' }}</span></td>
                            <td class="text-end text-nowrap">
                                @can('cms-edit')
                                    <a href="{{ route('admin.realisations.edit', $r) }}" class="btn btn-sm btn-outline-primary">Modifier</a>
                                    <form method="post" action="{{ route('admin.realisations.toggle', $r) }}" class="d-inline">@csrf<button type="submit" class="btn btn-sm btn-outline-secondary">{{ $r->publie ? 'Masquer' : 'Publier' }}</button></form>
                                @endcan
                                @can('cms-delete')
                                    <form method="post" action="{{ route('admin.realisations.destroy', $r) }}" class="d-inline" onsubmit="return confirm('Supprimer définitivement cette réalisation ?');">@csrf @method('DELETE')<button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button></form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-muted">Aucune réalisation. Créez-en une pour l’afficher sur le site.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
