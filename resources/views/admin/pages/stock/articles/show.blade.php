@extends('admin.master')
@section('title', $title)
@php
    use App\Models\Stock\Article as A;
    use App\Support\Facturation\Money;
    use App\Support\Stock\Qty;
    $unite = $article->uniteStock->symbole;
    $uniteAchat = ($article->uniteAchat ?? $article->uniteStock)->symbole;
    $ouvrirPrix = $errors->any() && old('fournisseur_id') !== null && old('prix_unitaire') !== null;
@endphp
@section('content')
    @include('admin.pages.stock._nav', ['titre' => $article->nom, 'actif' => 'articles'])

    <div class="fact-actions mb-3">
        <a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.stock.articles.index') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Retour aux articles</a>
        @can('stock-movement')<button type="button" class="tf-btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal-mouvement" data-stk-mouvement data-article-id="{{ $article->id }}" data-article-nom="{{ $article->nom }} ({{ $article->reference }})"><i class="fas fa-right-left" aria-hidden="true"></i> Enregistrer un mouvement</button>@endcan
        @can('stock-edit')<a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.stock.articles.edit', $article) }}"><i class="fas fa-pen" aria-hidden="true"></i> Modifier</a>@endcan
        @can('delete', $article)
            <form method="post" action="{{ route('admin.stock.articles.destroy', $article) }}" data-confirmer="Supprimer définitivement cet article ? Cette action est impossible à annuler." data-confirmer-titre="Supprimer l’article" data-confirmer-bouton="Supprimer" data-danger>
                @csrf @method('DELETE')
                <button type="submit" class="tf-btn btn-danger btn-sm"><i class="fas fa-trash-alt" aria-hidden="true"></i> Supprimer</button>
            </form>
        @endcan
    </div>

    <div class="adm-kpis">
        <div class="adm-card adm-kpi {{ in_array($etat, ['bas', 'rupture'], true) ? 'adm-kpi--alert' : '' }}">
            <span class="adm-kpi__label">Stock total</span>
            <span class="adm-kpi__value">{{ Qty::format($total) }} {{ $unite }}</span>
            <span class="adm-kpi__hint"><span class="adm-badge {{ A::classeEtat($etat) }}">{{ A::ETATS[$etat] }}</span></span>
        </div>
        <div class="adm-card adm-kpi">
            <span class="adm-kpi__label">Coût moyen pondéré</span>
            <span class="adm-kpi__value">{{ Money::fcfa($article->cmp) }}</span>
            <span class="adm-kpi__hint">par {{ $unite }} · valeur {{ Money::fcfa(Qty::valeur($total, $article->cmp)) }}</span>
        </div>
        <div class="adm-card adm-kpi">
            <span class="adm-kpi__label">Dernier prix d’achat</span>
            <span class="adm-kpi__value">{{ $article->dernier_prix_achat !== null ? Money::fcfa($article->dernier_prix_achat) : '—' }}</span>
            <span class="adm-kpi__hint">par {{ $unite }}, à la dernière réception</span>
        </div>
        <div class="adm-card adm-kpi">
            <span class="adm-kpi__label">Seuils</span>
            <span class="adm-kpi__value">{{ Qty::format($article->seuil_minimum) }} / {{ Qty::format($article->point_commande) }}</span>
            <span class="adm-kpi__hint">minimum / point de commande · cible {{ Qty::format($article->quantite_cible) }}</span>
        </div>
    </div>

    <div class="stk-grille-2 mb-30">
        <section class="adm-card" aria-labelledby="fiche-titre">
            <h2 class="adm-card__title" id="fiche-titre">Fiche</h2>
            <dl class="fact-kv">
                <dt>Référence</dt><dd>{{ $article->reference }}</dd>
                <dt>Type</dt><dd>{{ $article->libelleType() }}</dd>
                <dt>Catégorie</dt><dd>{{ $article->categorie?->nom ?? 'Sans catégorie' }}</dd>
                <dt>Unité de stock</dt><dd>{{ $article->uniteStock->libelle }} ({{ $unite }})</dd>
                <dt>Unité d’achat</dt><dd>{{ $article->unite_achat_id ? $article->uniteAchat->libelle . ' (' . $uniteAchat . ') · 1 = ' . Qty::format($article->coefficient_achat) . ' ' . $unite : 'Identique' }}</dd>
                <dt>Statut</dt><dd>{{ $article->actif ? 'Actif' : 'Inactif' }}</dd>
                <dt>Produit du catalogue</dt><dd>{{ $article->produit ? ($article->produit->fr_Product_Name ?: $article->produit->en_Product_Name) . ($article->suivre_ventes ? ' · ventes suivies' : ' · ventes non suivies') : '—' }}</dd>
                @if ($article->notes)<dt>Notes</dt><dd>{{ $article->notes }}</dd>@endif
            </dl>
            @if ($article->image)<img class="stk-thumb mt-3" src="{{ asset('uploaded_files/stock/' . $article->image) }}" alt="Image de l’article" style="width:96px;height:96px">@endif
        </section>

        <section class="adm-card" aria-labelledby="niveaux-titre">
            <h2 class="adm-card__title" id="niveaux-titre">Stock par emplacement</h2>
            <form method="post" action="{{ route('admin.stock.articles.seuils', $article) }}" novalidate>
                @csrf @method('PUT')
                <div class="table-responsive">
                    <table class="table fact-table">
                        <caption class="adm-sr-only">Quantité et seuil de chaque emplacement</caption>
                        <thead><tr><th scope="col">Emplacement</th><th scope="col" class="fact-num">Quantité</th><th scope="col">Seuil propre</th></tr></thead>
                        <tbody>
                            @foreach ($emplacements as $e)
                                @php $niveau = $article->niveaux->firstWhere('emplacement_id', $e->id); $bas = $niveau && $niveau->seuil_minimum !== null && Qty::cmp((string) $niveau->quantite, (string) $niveau->seuil_minimum) < 0; @endphp
                                <tr>
                                    <th scope="row">{{ $e->nom }}@if ($bas) <span class="adm-badge adm-badge--warning">Sous le seuil</span>@endif</th>
                                    <td class="fact-num">{{ Qty::format($niveau->quantite ?? '0') }} {{ $unite }}</td>
                                    <td>
                                        <label class="adm-sr-only" for="seuil-{{ $e->id }}">Seuil minimum à l’emplacement {{ $e->nom }}</label>
                                        <input id="seuil-{{ $e->id }}" class="stk-compte" name="seuils[{{ $e->id }}]" inputmode="decimal" value="{{ old('seuils.' . $e->id, $niveau?->seuil_minimum !== null ? Qty::format($niveau->seuil_minimum) : '') }}" placeholder="Aucun" @can('stock-edit') @else disabled @endcan>
                                        @error('seuils.' . $e->id)<span class="tf-error">{{ $message }}</span>@enderror
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @can('stock-edit')<button type="submit" class="tf-btn btn-stroke btn-sm">Enregistrer les seuils</button>@endcan
            </form>
        </section>
    </div>

    <section class="adm-card mb-30" aria-labelledby="prix-titre">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-2">
            <h2 class="adm-card__title mb-0" id="prix-titre">Fournisseurs et prix d’achat</h2>
            @can('achats-edit')<button type="button" class="tf-btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal-prix"><i class="fas fa-plus" aria-hidden="true"></i> Ajouter un prix</button>@endcan
        </div>
        <p class="stk-sous-titre">Prix par {{ $uniteAchat }} (unité d’achat), en FCFA. Chaque changement de prix est conservé dans l’historique.</p>
        <div class="table-responsive">
            <table class="table fact-table align-middle">
                <caption class="adm-sr-only">Prix d’achat par fournisseur</caption>
                <thead><tr><th scope="col">Fournisseur</th><th scope="col">Référence</th><th scope="col" class="fact-num">Prix</th><th scope="col" class="fact-num d-none d-md-table-cell">Qté min.</th><th scope="col" class="d-none d-md-table-cell">Valable jusqu’au</th><th scope="col">Statut</th><th scope="col"><span class="adm-sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @forelse ($article->fournisseurs as $p)
                        <tr>
                            <td><a href="{{ route('admin.stock.fournisseurs.show', $p->fournisseur_id) }}">{{ $p->fournisseur->raison_sociale }}</a>
                                @if ($p->historique->count() > 1)
                                    <details><summary class="small">Historique des prix</summary>
                                        <ul class="stk-historique">@foreach ($p->historique as $h)<li>{{ $h->created_at?->format('d/m/Y') }} : {{ Money::fcfa($h->prix_unitaire) }}</li>@endforeach</ul></details>
                                @endif
                            </td>
                            <td>{{ $p->reference_fournisseur ?: '—' }}</td>
                            <td class="fact-num">{{ Money::fcfa($p->prix_unitaire) }}</td>
                            <td class="fact-num d-none d-md-table-cell">{{ Qty::format($p->quantite_minimale) }}</td>
                            <td class="d-none d-md-table-cell"><span @class(['fact-retard' => $p->estExpire()])>{{ $p->valide_jusqu_au?->format('d/m/Y') ?? '—' }}</span></td>
                            <td>@if (! $p->actif)<span class="adm-badge adm-badge--muted">Retiré</span>@elseif ($p->prefere)<span class="adm-badge adm-badge--primary">Préféré</span>@endif @if ($p->actif && $p->estExpire())<span class="adm-badge adm-badge--danger">Expiré</span>@endif</td>
                            <td class="text-end">
                                @can('achats-edit')@if ($p->actif)
                                    <form method="post" action="{{ route('admin.stock.prix.destroy', $p) }}" data-confirmer="Retirer ce prix ? Il ne sera plus proposé pour les commandes, mais son historique est conservé." data-confirmer-titre="Retirer le prix" data-confirmer-bouton="Retirer" data-danger>
                                        @csrf @method('DELETE')<button type="submit" class="tf-btn btn-stroke btn-sm">Retirer<span class="adm-sr-only"> le prix de {{ $p->fournisseur->raison_sociale }}</span></button>
                                    </form>
                                @endif @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="fact-vide">Aucun fournisseur renseigné pour cet article.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if ($article->nomenclature || $utilisations->isNotEmpty())
        <section class="adm-card mb-30" aria-labelledby="bom-titre">
            <h2 class="adm-card__title" id="bom-titre">Nomenclatures</h2>
            @if ($article->nomenclature)
                <p><strong>Composition de cet article</strong> (pour 1 {{ $unite }}) :</p>
                <ul class="adm-list mb-3">@foreach ($article->nomenclature->lignes as $l)<li><span><a href="{{ route('admin.stock.articles.show', $l->composant_id) }}">{{ $l->composant->nom }}</a></span><span>{{ Qty::format($l->quantite) }} {{ $l->composant->uniteStock->symbole }}@if ((float) $l->perte_pct > 0) + {{ Qty::format($l->perte_pct) }} % de perte @endif</span></li>@endforeach</ul>
            @endif
            @if ($utilisations->isNotEmpty())
                <p><strong>Utilisé dans :</strong></p>
                <ul class="adm-list">@foreach ($utilisations as $u)<li><span><a href="{{ route('admin.stock.articles.show', $u->nomenclature->article_id) }}">{{ $u->nomenclature->article->nom }}</a></span><span>{{ Qty::format($u->quantite) }} {{ $unite }} par unité</span></li>@endforeach</ul>
            @endif
        </section>
    @endif

    <section class="adm-card mb-30" aria-labelledby="hist-titre">
        <h2 class="adm-card__title" id="hist-titre">Historique des mouvements</h2>
        <div class="table-responsive">
            <table class="table fact-table align-middle">
                <caption class="adm-sr-only">Journal des mouvements de cet article</caption>
                <thead><tr><th scope="col">Date</th><th scope="col">Type</th><th scope="col">Emplacement</th><th scope="col" class="fact-num">Quantité</th><th scope="col" class="fact-num d-none d-md-table-cell">Solde</th><th scope="col" class="d-none d-lg-table-cell">Référence et motif</th><th scope="col" class="d-none d-lg-table-cell">Par</th></tr></thead>
                <tbody>
                    @forelse ($mouvements as $m)
                        <tr>
                            <td>{{ $m->date_mouvement->format('d/m/Y H:i') }}</td>
                            <td>{{ $m->libelleType() }}</td>
                            <td>{{ $m->emplacement->nom }}</td>
                            <td class="fact-num {{ Qty::estNegatif((string) $m->quantite) ? 'stk-neg' : 'stk-pos' }}">{{ Qty::estPositif((string) $m->quantite) ? '+' : '' }}{{ Qty::format($m->quantite) }}</td>
                            <td class="fact-num d-none d-md-table-cell">{{ Qty::format($m->solde_apres) }}</td>
                            <td class="d-none d-lg-table-cell">{{ $m->reference_document }}@if ($m->reference_document && $m->motif) · @endif{{ $m->motif }}</td>
                            <td class="d-none d-lg-table-cell">{{ $m->utilisateur?->name ?? 'Système' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="fact-vide">Aucun mouvement pour cet article.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $mouvements->links('pagination::bootstrap-4') }}
    </section>

    @can('stock-movement')@include('admin.pages.stock._mouvement_modal')@endcan

    @can('achats-edit')
        <div class="modal fade" id="modal-prix" tabindex="-1" aria-labelledby="modal-prix-titre" aria-hidden="true" @if ($ouvrirPrix) data-ouvrir-erreur @endif>
            <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="modal-prix-titre">Prix d’achat de {{ $article->nom }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                    </div>
                    <form method="post" action="{{ route('admin.stock.prix.store') }}" novalidate>
                        @csrf
                        <input type="hidden" name="article_id" value="{{ $article->id }}">
                        <div class="modal-body">
                            <div class="fact-modal-cols">
                                <section aria-labelledby="px-qui">
                                    <h3 class="h6 mb-3" id="px-qui">Fournisseur</h3>
                                    <div class="tf-field">
                                        <label for="px-fournisseur">Fournisseur *</label>
                                        <select id="px-fournisseur" name="fournisseur_id" required @error('fournisseur_id') aria-invalid="true" aria-describedby="px-fournisseur-e" @enderror>
                                            <option value="">Choisir</option>@foreach ($fournisseursDispo as $f)<option value="{{ $f->id }}" @selected((int) old('fournisseur_id') === $f->id)>{{ $f->raison_sociale }}</option>@endforeach
                                        </select>
                                        @error('fournisseur_id')<span class="tf-error" id="px-fournisseur-e">{{ $message }}</span>@enderror
                                    </div>
                                    <div class="tf-field"><label for="px-ref">Référence chez le fournisseur</label><input id="px-ref" name="reference_fournisseur" value="{{ old('reference_fournisseur') }}" maxlength="80"></div>
                                    <div class="tf-field mb-0"><label for="px-delai">Délai de livraison (jours)</label><input id="px-delai" name="delai_jours" inputmode="numeric" value="{{ old('delai_jours') }}"></div>
                                </section>
                                <section aria-labelledby="px-prix">
                                    <h3 class="h6 mb-3" id="px-prix">Prix et conditions</h3>
                                    <div class="tf-field">
                                        <label for="px-montant">Prix par {{ $uniteAchat }} (FCFA) *</label>
                                        <input id="px-montant" name="prix_unitaire" inputmode="numeric" value="{{ old('prix_unitaire') }}" required @error('prix_unitaire') aria-invalid="true" aria-describedby="px-montant-e" @enderror>
                                        @error('prix_unitaire')<span class="tf-error" id="px-montant-e">{{ $message }}</span>@enderror
                                        <span class="tf-hint">Un fournisseur déjà renseigné voit son prix mis à jour ; l’ancien reste dans l’historique.</span>
                                    </div>
                                    <div class="tf-field"><label for="px-min">Quantité minimale de commande ({{ $uniteAchat }})</label><input id="px-min" name="quantite_minimale" inputmode="decimal" value="{{ old('quantite_minimale') }}"></div>
                                    <div class="tf-field"><label for="px-valide">Prix valable jusqu’au</label><input id="px-valide" type="date" name="valide_jusqu_au" value="{{ old('valide_jusqu_au') }}"></div>
                                    <div class="stk-cases"><label><input type="checkbox" name="prefere" value="1" @checked(old('prefere'))> Fournisseur préféré pour cet article</label></div>
                                </section>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="tf-btn btn-stroke" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" class="tf-btn btn-primary">Enregistrer le prix</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/facturation/facturation.js') }}"></script>
    <script src="{{ asset('backend/js/stock/stock.js') }}"></script>
@endpush
