@extends('admin.master', ['menu' => 'marketing', 'submenu' => 'chat'])
@section('title', $title)
@php
    use App\Models\Chat\ChatKbArticle;
    $filtreCat = $filtres['categorie'] ?? '';
    $lien = fn (array $p) => route('admin.chat.kb.index', array_filter(array_merge(request()->query(), $p, ['page' => null]), fn ($v) => $v !== null && $v !== ''));
    $peutModifier = auth()->user()->can('chat-kb-edit');
    $peutCreer = auth()->user()->can('chat-kb-create');
@endphp
@section('content')
    @include('admin.pages.chat._nav', ['titre' => 'Base de connaissances', 'actif' => 'base'])

    <div class="bg-style p-3 mb-30">
        <p class="text-muted">Les réponses de l’assistant viennent de cette base. Les variables @{{whatsapp}}, @{{telephone}}, @{{adresse}}, @{{email}} et @{{delai_livraison}} sont remplacées par les réglages du site au moment de l’affichage. Un article « à valider » doit être relu avant de s’y fier.</p>

        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <ul class="nav nav-pills gap-1" aria-label="Filtrer les articles">
                <li class="nav-item"><a class="nav-link {{ empty($filtres['statut']) && empty($filtres['a_valider']) ? 'active' : '' }}" href="{{ route('admin.chat.kb.index') }}">Tous <span class="badge bg-secondary">{{ $compteurs['total'] }}</span></a></li>
                <li class="nav-item"><a class="nav-link {{ !empty($filtres['a_valider']) ? 'active' : '' }}" href="{{ route('admin.chat.kb.index', ['a_valider' => 1]) }}">À valider <span class="badge bg-secondary">{{ $compteurs['a_valider'] }}</span></a></li>
                <li class="nav-item"><a class="nav-link {{ ($filtres['statut'] ?? '') === 'brouillon' ? 'active' : '' }}" href="{{ route('admin.chat.kb.index', ['statut' => 'brouillon']) }}">Brouillons <span class="badge bg-secondary">{{ $compteurs['brouillons'] }}</span></a></li>
            </ul>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#kbTestModal">Tester une question</button>
                @can('chat-kb-import')
                    <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#kbImportModal">Importer (CSV)</button>
                @endcan
                @can('chat-kb-export')
                    <a class="btn btn-outline-secondary" href="{{ route('admin.chat.kb.export') }}">Exporter (CSV)</a>
                @endcan
                @if ($peutCreer)
                    <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#kbCatModal">Catégories</button>
                    <button type="button" class="btn btn-primary" id="kb-nouveau">Nouvel article</button>
                @endif
            </div>
        </div>

        <form method="get" action="{{ route('admin.chat.kb.index') }}" class="row g-2 mb-3">
            @if (!empty($filtres['statut']))<input type="hidden" name="statut" value="{{ $filtres['statut'] }}">@endif
            @if (!empty($filtres['a_valider']))<input type="hidden" name="a_valider" value="1">@endif
            <div class="col-12 col-md-5"><input type="search" class="form-control" name="q" value="{{ $filtres['q'] ?? '' }}" placeholder="Rechercher un article" aria-label="Recherche"></div>
            <div class="col-6 col-md-4">
                <select name="categorie" class="form-select" aria-label="Catégorie" onchange="this.form.submit()">
                    <option value="">Toutes les catégories</option>
                    @foreach ($categories as $c)<option value="{{ $c->id }}" {{ ((string) $filtreCat === (string) $c->id) ? 'selected' : '' }}>{{ $c->nom }}</option>@endforeach
                </select>
            </div>
            <div class="col-6 col-md-3"><button class="btn btn-secondary w-100" type="submit">Rechercher</button></div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th scope="col">Article</th>
                        <th scope="col" class="d-none d-md-table-cell">Catégorie</th>
                        <th scope="col">Statut</th>
                        <th scope="col" class="d-none d-lg-table-cell text-end">Utilisations</th>
                        <th scope="col" class="d-none d-lg-table-cell text-end">Votes</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($articles as $a)
                        @php
                            $donnees = [
                                'id' => $a->id, 'categorie_id' => $a->categorie_id, 'titre' => $a->titre, 'question' => $a->question,
                                'variantes' => implode("\n", (array) $a->variantes), 'reponse' => $a->reponse, 'details' => $a->details,
                                'mots_cles' => implode(', ', (array) $a->mots_cles), 'actions' => array_values((array) $a->actions), 'statut' => $a->statut,
                                'priorite' => $a->priorite, 'ordre' => $a->ordre, 'a_valider' => $a->a_valider, 'relu_le' => $a->relu_le?->format('Y-m-d'),
                                'url' => route('admin.chat.kb.update', $a),
                            ];
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $a->titre }}</strong>
                                @if ($a->a_valider)<span class="adm-badge adm-badge--warning ms-1">À valider</span>@endif
                                <div class="small text-muted">{{ \Illuminate\Support\Str::limit($a->question, 90) }}</div>
                            </td>
                            <td class="d-none d-md-table-cell">{{ $a->categorie?->nom ?? '—' }}</td>
                            <td><span class="adm-badge {{ $a->statut === 'publie' ? 'adm-badge--success' : 'adm-badge--muted' }}">{{ ChatKbArticle::STATUTS[$a->statut] }}</span></td>
                            <td class="d-none d-lg-table-cell text-end">{{ $a->utilisations }}</td>
                            <td class="d-none d-lg-table-cell text-end">{{ $a->votes_utiles }} / {{ $a->votes_inutiles }}</td>
                            <td>
                                <div class="chat-actions">
                                    @if ($peutModifier)
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-kb-edit="{{ json_encode($donnees) }}">Modifier<span class="visually-hidden"> {{ $a->titre }}</span></button>
                                        <form method="post" action="{{ route('admin.chat.kb.publication', $a) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-secondary" type="submit">{{ $a->statut === 'publie' ? 'Dépublier' : 'Publier' }}<span class="visually-hidden"> {{ $a->titre }}</span></button></form>
                                        @if ($a->a_valider)
                                            <form method="post" action="{{ route('admin.chat.kb.relu', $a) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-success" type="submit">Marquer relu<span class="visually-hidden"> {{ $a->titre }}</span></button></form>
                                        @endif
                                    @endif
                                    @if ($peutCreer)
                                        <form method="post" action="{{ route('admin.chat.kb.dupliquer', $a) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-secondary" type="submit">Dupliquer<span class="visually-hidden"> {{ $a->titre }}</span></button></form>
                                    @endif
                                    @can('chat-kb-delete')
                                        <form method="post" action="{{ route('admin.chat.kb.destroy', $a) }}" class="d-inline" onsubmit="return confirm('Supprimer l’article « {{ addslashes($a->titre) }} » ?');">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Supprimer<span class="visually-hidden"> {{ $a->titre }}</span></button></form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Aucun article ne correspond à votre recherche.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">{{ $articles->total() }} article(s)</small>
            {{ $articles->links('pagination::bootstrap-4') }}
        </div>
    </div>

    {{-- Modale XL : article en deux colonnes (contenu / réglages et aperçu) --}}
    <div class="modal fade" id="kbModal" tabindex="-1" aria-labelledby="kbModalTitre" aria-hidden="true"
        data-url-store="{{ route('admin.chat.kb.store') }}" data-url-test="{{ route('admin.chat.kb.tester') }}" data-nouvelle="{{ $filtres['nouvelle'] ?? '' }}"
        data-errors="{{ $errors->any() ? '1' : '0' }}">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="kbModalTitre">Nouvel article</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <form id="kb-form" method="post" action="{{ route('admin.chat.kb.store') }}" novalidate>
                        @csrf
                        <input type="hidden" name="_method" value="PUT" id="kb-method" disabled>
                    </form>
                    <div class="row g-4">
                        <div class="col-lg-7">
                            <h6 class="mb-3">Contenu</h6>
                            <div class="mb-3"><label class="form-label" for="kb-titre">Titre *</label><input class="form-control" id="kb-titre" name="titre" form="kb-form" maxlength="190" required></div>
                            <div class="mb-3"><label class="form-label" for="kb-question">Question type *</label><input class="form-control" id="kb-question" name="question" form="kb-form" maxlength="255" required></div>
                            <div class="mb-3"><label class="form-label" for="kb-variantes">Variantes et synonymes <small class="text-muted">(une par ligne)</small></label><textarea class="form-control" id="kb-variantes" name="variantes" form="kb-form" rows="3"></textarea></div>
                            <div class="mb-3"><label class="form-label" for="kb-reponse">Réponse courte * <small class="text-muted">(texte simple, français clair)</small></label><textarea class="form-control" id="kb-reponse" name="reponse" form="kb-form" rows="4" maxlength="2000" required></textarea></div>
                            <div class="mb-3"><label class="form-label" for="kb-details">Détails <small class="text-muted">(facultatif)</small></label><textarea class="form-control" id="kb-details" name="details" form="kb-form" rows="3" maxlength="5000"></textarea></div>
                            <div class="mb-3"><label class="form-label" for="kb-mots">Mots-clés <small class="text-muted">(séparés par des virgules)</small></label><input class="form-control" id="kb-mots" name="mots_cles" form="kb-form"></div>
                        </div>
                        <div class="col-lg-5">
                            <h6 class="mb-3">Réglages</h6>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="kb-categorie">Catégorie</label>
                                    <select class="form-select" id="kb-categorie" name="categorie_id" form="kb-form"><option value="">— Aucune —</option>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="kb-statut">Statut</label>
                                    <select class="form-select" id="kb-statut" name="statut" form="kb-form">@foreach (ChatKbArticle::STATUTS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                                </div>
                                <div class="col-md-4"><label class="form-label" for="kb-priorite">Priorité (1 à 10)</label><input class="form-control" id="kb-priorite" type="number" min="1" max="10" name="priorite" form="kb-form" value="5"></div>
                                <div class="col-md-4"><label class="form-label" for="kb-ordre">Ordre</label><input class="form-control" id="kb-ordre" type="number" min="0" max="9999" name="ordre" form="kb-form" value="0"></div>
                                <div class="col-md-4"><label class="form-label" for="kb-relu">Relu le</label><input class="form-control" id="kb-relu" type="date" name="relu_le" form="kb-form"></div>
                                <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="kb-avalider" name="a_valider" value="1" form="kb-form"><label class="form-check-label" for="kb-avalider">À valider (relecture nécessaire)</label></div></div>
                            </div>

                            <h6 class="mb-2">Boutons d’action <small class="text-muted fw-normal">(4 au plus)</small></h6>
                            @for ($i = 0; $i < 3; $i++)
                                <div class="chat-action-ligne">
                                    <select class="form-select" name="actions[{{ $i }}][type]" form="kb-form" aria-label="Type du bouton {{ $i + 1 }}" data-action-type>
                                        <option value="">— Aucun bouton —</option>
                                        @foreach ($actionsDispo as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                                    </select>
                                    <input class="form-control" name="actions[{{ $i }}][label]" form="kb-form" maxlength="40" placeholder="Libellé" aria-label="Libellé du bouton {{ $i + 1 }}">
                                    <input class="form-control" name="actions[{{ $i }}][url]" form="kb-form" maxlength="190" placeholder="Chemin : /boutique" aria-label="Chemin du lien du bouton {{ $i + 1 }}">
                                    <select class="form-select service" name="actions[{{ $i }}][service]" form="kb-form" aria-label="Service préchoisi du bouton {{ $i + 1 }}">
                                        <option value="">Service du devis : au choix du visiteur</option>
                                        @foreach ($services as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                                    </select>
                                </div>
                            @endfor

                            <h6 class="mt-4 mb-2">Aperçu : ce que répondrait l’assistant</h6>
                            <label class="form-label" for="kb-test-q">Question de test</label>
                            <div class="input-group mb-2">
                                <input class="form-control" id="kb-test-q" maxlength="500" placeholder="Ex. : combien pour une enseigne">
                                <button type="button" class="btn btn-outline-primary" id="kb-test-go">Tester</button>
                            </div>
                            <div class="chat-apercu" id="kb-test-out" role="status" aria-live="polite">Le résultat s’affiche ici.</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                    <button type="submit" class="btn btn-primary" form="kb-form">Enregistrer</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Test rapide d'une question (sans ouvrir d'article) --}}
    <div class="modal fade" id="kbTestModal" tabindex="-1" aria-labelledby="kbTestTitre" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title" id="kbTestTitre">Tester une question</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
                <div class="modal-body">
                    <label class="form-label" for="kb-test2-q">Question d’un visiteur</label>
                    <div class="input-group mb-3">
                        <input class="form-control" id="kb-test2-q" maxlength="500" placeholder="Ex. : comment payer par whatsapp">
                        <button type="button" class="btn btn-primary" id="kb-test2-go">Tester</button>
                    </div>
                    <div class="chat-apercu" id="kb-test2-out" role="status" aria-live="polite">Le résultat s’affiche ici : réponse, boutons et score de confiance de chaque résultat.</div>
                </div>
            </div>
        </div>
    </div>

    @can('chat-kb-import')
        <div class="modal fade" id="kbImportModal" tabindex="-1" aria-labelledby="kbImportTitre" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title" id="kbImportTitre">Importer des articles (CSV)</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
                    <form method="post" action="{{ route('admin.chat.kb.import') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="modal-body">
                            <p>Séparateur « ; », encodage UTF-8. Colonnes obligatoires : titre, question, réponse. Si le fichier contient une erreur, rien n’est importé. Les articles importés sont marqués « à valider ». Les cellules commençant par = + - ou @ sont neutralisées.</p>
                            <p><a href="{{ route('admin.chat.kb.modele') }}">Télécharger le modèle CSV</a></p>
                            <label class="form-label" for="kb-fichier">Fichier CSV (1 Mo maximum)</label>
                            <input class="form-control" type="file" id="kb-fichier" name="fichier" accept=".csv,text/csv" required>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Importer</button></div>
                    </form>
                </div>
            </div>
        </div>
    @endcan

    @if ($peutCreer)
        <div class="modal fade" id="kbCatModal" tabindex="-1" aria-labelledby="kbCatTitre" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title" id="kbCatTitre">Catégories</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
                    <div class="modal-body">
                        <ul class="list-unstyled">
                            @foreach ($categories as $c)
                                <li class="d-flex justify-content-between align-items-center mb-2">
                                    <span>{{ $c->nom }}</span>
                                    @can('chat-kb-delete')
                                        <form method="post" action="{{ route('admin.chat.categories.destroy', $c) }}" onsubmit="return confirm('Supprimer la catégorie « {{ addslashes($c->nom) }} » ? Ses articles sont conservés.');">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Supprimer<span class="visually-hidden"> {{ $c->nom }}</span></button></form>
                                    @endcan
                                </li>
                            @endforeach
                        </ul>
                        <form method="post" action="{{ route('admin.chat.categories.store') }}" class="d-flex gap-2">
                            @csrf
                            <label class="visually-hidden" for="cat-nom">Nom de la nouvelle catégorie</label>
                            <input class="form-control" id="cat-nom" name="nom" maxlength="120" placeholder="Nouvelle catégorie" required>
                            <button class="btn btn-primary" type="submit">Ajouter</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('post_scripts')
    @if ($errors->any())<script type="application/json" id="kb-old">@json(old())</script>@endif
    <script src="{{ asset('backend/js/admin/chat-kb.js') }}?v={{ filemtime(public_path('backend/js/admin/chat-kb.js')) }}"></script>
@endpush
