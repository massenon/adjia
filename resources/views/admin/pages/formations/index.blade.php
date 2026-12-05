@extends('admin.master', ['menu' => 'contenu', 'submenu' => 'formations'])
@section('title', $title)
@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="breadcrumb__content">
                <div class="breadcrumb__content__left">
                    <div class="breadcrumb__title"><h2>Formations</h2></div>
                </div>
                <div class="breadcrumb__content__right">
                    <nav aria-label="breadcrumb">
                        <ul class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Accueil</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Formations</li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-style p-3 mb-30">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <p class="text-muted mb-0">Seules les formations publiées apparaissent sur la page /formations du site. Le prix saisi est affiché sur le site ; sans prix, le site indique « Sur demande ».</p>
            @can('cms-create')
                <a href="{{ route('admin.formations.create') }}" class="btn btn-primary">Nouvelle formation</a>
            @endcan
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Ordre</th>
                        <th scope="col">Formation</th>
                        <th scope="col">Niveau</th>
                        <th scope="col">Durée</th>
                        <th scope="col">Prix interne (FCFA)</th>
                        <th scope="col">Sessions</th>
                        <th scope="col">Inscriptions</th>
                        <th scope="col">Statut</th>
                        <th scope="col" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($formations as $f)
                        <tr>
                            <td class="text-nowrap">
                                {{ $f->ordre }}
                                @can('cms-edit')
                                    <form method="post" action="{{ route('admin.formations.ordre', [$f, 'haut']) }}" class="d-inline">@csrf<button type="submit" class="btn btn-sm btn-outline-secondary" aria-label="Monter {{ $f->titre }}" title="Monter" @disabled($loop->first)>&uarr;</button></form>
                                    <form method="post" action="{{ route('admin.formations.ordre', [$f, 'bas']) }}" class="d-inline">@csrf<button type="submit" class="btn btn-sm btn-outline-secondary" aria-label="Descendre {{ $f->titre }}" title="Descendre" @disabled($loop->last)>&darr;</button></form>
                                @endcan
                            </td>
                            <td><strong>{{ $f->titre }}</strong><br><span class="text-muted small">/formations/{{ $f->slug }}</span></td>
                            <td>{{ \App\Models\Formation::NIVEAUX[$f->niveau] ?? $f->niveau }}</td>
                            <td>{{ $f->duree() ?? '—' }}</td>
                            <td>{{ $f->prix ? number_format($f->prix, 0, ',', ' ') : '—' }}</td>
                            <td>{{ $f->sessions_count }}</td>
                            <td>{{ $f->inscriptions_count }}</td>
                            <td><span class="badge {{ $f->publie ? 'bg-success' : 'bg-secondary' }}">{{ $f->publie ? 'Publiée' : 'Brouillon' }}</span></td>
                            <td class="text-end text-nowrap">
                                @can('cms-edit')
                                    <a href="{{ route('admin.formations.edit', $f) }}" class="btn btn-sm btn-outline-primary">Modifier</a>
                                    <form method="post" action="{{ route('admin.formations.toggle', $f) }}" class="d-inline">@csrf<button type="submit" class="btn btn-sm btn-outline-secondary">{{ $f->publie ? 'Dépublier' : 'Publier' }}</button></form>
                                @endcan
                                @can('cms-create')
                                    <form method="post" action="{{ route('admin.formations.dupliquer', $f) }}" class="d-inline">@csrf<button type="submit" class="btn btn-sm btn-outline-secondary">Dupliquer</button></form>
                                @endcan
                                @can('cms-delete')
                                    <form method="post" action="{{ route('admin.formations.destroy', $f) }}" class="d-inline" onsubmit="return confirm('Supprimer définitivement cette formation ?');">@csrf @method('DELETE')<button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button></form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-muted">Aucune formation. Créez-en une pour l’afficher sur le site.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
