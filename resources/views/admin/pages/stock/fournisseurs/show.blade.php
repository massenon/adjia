@extends('admin.master')
@section('title', $title)
@php
    use App\Support\Facturation\Money;
    use App\Support\Stock\Qty;
    $ouvrirPrix = $errors->any() && old('article_id') !== null && old('prix_unitaire') !== null;
@endphp
@section('content')
    @include('admin.pages.stock._nav', ['titre' => $fournisseur->raison_sociale, 'actif' => 'fournisseurs'])

    <div class="fact-actions mb-3">
        <a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.stock.fournisseurs.index') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Retour aux fournisseurs</a>
        @can('achats-create')<a class="tf-btn btn-primary btn-sm" href="{{ route('admin.stock.bons.create', ['fournisseur_id' => $fournisseur->id]) }}"><i class="fas fa-file-invoice" aria-hidden="true"></i> Nouveau bon de commande</a>@endcan
        @can('achats-edit')<a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.stock.fournisseurs.edit', $fournisseur) }}"><i class="fas fa-pen" aria-hidden="true"></i> Modifier</a>@endcan
        @can('achats-delete')
            <form method="post" action="{{ route('admin.stock.fournisseurs.destroy', $fournisseur) }}" data-confirmer="Supprimer ce fournisseur ? Cette action est impossible à annuler." data-confirmer-titre="Supprimer le fournisseur" data-confirmer-bouton="Supprimer" data-danger>
                @csrf @method('DELETE')<button type="submit" class="tf-btn btn-danger btn-sm"><i class="fas fa-trash-alt" aria-hidden="true"></i> Supprimer</button>
            </form>
        @endcan
    </div>

    <div class="stk-grille-2 mb-30">
        <section class="adm-card" aria-labelledby="coord-titre">
            <h2 class="adm-card__title" id="coord-titre">Coordonnées</h2>
            <dl class="fact-kv">
                <dt>Statut</dt><dd><span class="adm-badge {{ $fournisseur->actif ? 'adm-badge--success' : 'adm-badge--muted' }}">{{ $fournisseur->actif ? 'Actif' : 'Inactif' }}</span></dd>
                <dt>Contact</dt><dd>{{ $fournisseur->contact ?: '—' }}</dd>
                <dt>Téléphone</dt><dd>{{ $fournisseur->telephone ?: '—' }}</dd>
                <dt>WhatsApp</dt><dd>{{ $fournisseur->whatsapp ?: '—' }}</dd>
                <dt>E-mail</dt><dd>{{ $fournisseur->email ?: '—' }}</dd>
                <dt>Adresse</dt><dd>{{ trim(implode(', ', array_filter([$fournisseur->adresse, $fournisseur->ville, $fournisseur->pays]))) ?: '—' }}</dd>
            </dl>
        </section>
        <section class="adm-card" aria-labelledby="cond-titre">
            <h2 class="adm-card__title" id="cond-titre">Conditions</h2>
            <dl class="fact-kv">
                <dt>Paiement</dt><dd>{{ $fournisseur->conditions_paiement ?: '—' }}</dd>
                <dt>Délai moyen</dt><dd>{{ $fournisseur->delai_moyen_jours !== null ? $fournisseur->delai_moyen_jours . ' jour(s)' : '—' }}</dd>
                <dt>IFU</dt><dd>{{ $fournisseur->ifu ?: '—' }}</dd>
                <dt>RCCM</dt><dd>{{ $fournisseur->rccm ?: '—' }}</dd>
                @if ($fournisseur->notes)<dt>Notes</dt><dd>{{ $fournisseur->notes }}</dd>@endif
            </dl>
        </section>
    </div>

    <section class="adm-card mb-30" aria-labelledby="prix-titre">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-2">
            <h2 class="adm-card__title mb-0" id="prix-titre">Articles et prix d’achat</h2>
            @can('achats-edit')<button type="button" class="tf-btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal-prix"><i class="fas fa-plus" aria-hidden="true"></i> Ajouter un article</button>@endcan
        </div>
        <div class="table-responsive">
            <table class="table fact-table align-middle">
                <caption class="adm-sr-only">Articles vendus par ce fournisseur</caption>
                <thead><tr><th scope="col">Article</th><th scope="col">Référence fournisseur</th><th scope="col" class="fact-num">Prix</th><th scope="col" class="d-none d-md-table-cell">Valable jusqu’au</th><th scope="col">Statut</th></tr></thead>
                <tbody>
                    @forelse ($prix as $p)
                        <tr>
                            <td><a href="{{ route('admin.stock.articles.show', $p->article_id) }}">{{ $p->article->nom }}</a>
                                @if ($p->historique->count() > 1)<details><summary class="small">Historique des prix</summary><ul class="stk-historique">@foreach ($p->historique as $h)<li>{{ $h->created_at?->format('d/m/Y') }} : {{ Money::fcfa($h->prix_unitaire) }}</li>@endforeach</ul></details>@endif
                            </td>
                            <td>{{ $p->reference_fournisseur ?: '—' }}</td>
                            <td class="fact-num">{{ Money::fcfa($p->prix_unitaire) }} / {{ ($p->article->uniteAchat ?? $p->article->uniteStock)->symbole }}</td>
                            <td class="d-none d-md-table-cell"><span @class(['fact-retard' => $p->estExpire()])>{{ $p->valide_jusqu_au?->format('d/m/Y') ?? '—' }}</span></td>
                            <td>@if (! $p->actif)<span class="adm-badge adm-badge--muted">Retiré</span>@elseif ($p->prefere)<span class="adm-badge adm-badge--primary">Préféré</span>@endif @if ($p->actif && $p->estExpire())<span class="adm-badge adm-badge--danger">Expiré</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="fact-vide">Aucun article renseigné pour ce fournisseur.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="adm-card mb-30" aria-labelledby="bons-titre">
        <h2 class="adm-card__title" id="bons-titre">Derniers bons de commande</h2>
        <div class="table-responsive">
            <table class="table fact-table align-middle">
                <caption class="adm-sr-only">Bons de commande de ce fournisseur</caption>
                <thead><tr><th scope="col">Numéro</th><th scope="col">Émission</th><th scope="col" class="fact-num">Total</th><th scope="col">Statut</th></tr></thead>
                <tbody>
                    @forelse ($bons as $b)
                        <tr><td><a href="{{ route('admin.stock.bons.show', $b) }}"><strong>{{ $b->reference() }}</strong></a></td><td>{{ $b->date_emission?->format('d/m/Y') ?? '—' }}</td><td class="fact-num">{{ Money::fcfa($b->total) }}</td><td><span class="adm-badge {{ $b->classeBadge() }}">{{ $b->libelleStatut() }}</span>@if ($b->estEnRetard()) <span class="adm-badge adm-badge--danger">En retard</span>@endif</td></tr>
                    @empty
                        <tr><td colspan="4" class="fact-vide">Aucun bon de commande pour ce fournisseur.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @can('achats-edit')
        <div class="modal fade" id="modal-prix" tabindex="-1" aria-labelledby="modal-prix-titre" aria-hidden="true" @if ($ouvrirPrix) data-ouvrir-erreur @endif>
            <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="modal-prix-titre">Ajouter ou modifier un prix chez {{ $fournisseur->raison_sociale }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                    </div>
                    <form method="post" action="{{ route('admin.stock.prix.store') }}" novalidate>
                        @csrf
                        <input type="hidden" name="fournisseur_id" value="{{ $fournisseur->id }}">
                        <div class="modal-body">
                            <div class="fact-modal-cols">
                                <section aria-labelledby="px-art">
                                    <h3 class="h6 mb-3" id="px-art">Article</h3>
                                    <div class="tf-field">
                                        <label for="px-article">Article *</label>
                                        <select id="px-article" name="article_id" required @error('article_id') aria-invalid="true" aria-describedby="px-article-e" @enderror>
                                            <option value="">Choisir</option>@foreach ($articlesDispo as $a)<option value="{{ $a->id }}" @selected((int) old('article_id') === $a->id)>{{ $a->nom }} ({{ $a->reference }})</option>@endforeach
                                        </select>
                                        @error('article_id')<span class="tf-error" id="px-article-e">{{ $message }}</span>@enderror
                                    </div>
                                    <div class="tf-field"><label for="px-ref">Référence chez le fournisseur</label><input id="px-ref" name="reference_fournisseur" value="{{ old('reference_fournisseur') }}" maxlength="80"></div>
                                    <div class="tf-field mb-0"><label for="px-delai">Délai de livraison (jours)</label><input id="px-delai" name="delai_jours" inputmode="numeric" value="{{ old('delai_jours') }}"></div>
                                </section>
                                <section aria-labelledby="px-prix">
                                    <h3 class="h6 mb-3" id="px-prix">Prix et conditions</h3>
                                    <div class="tf-field">
                                        <label for="px-montant">Prix par unité d’achat (FCFA) *</label>
                                        <input id="px-montant" name="prix_unitaire" inputmode="numeric" value="{{ old('prix_unitaire') }}" required @error('prix_unitaire') aria-invalid="true" aria-describedby="px-montant-e" @enderror>
                                        @error('prix_unitaire')<span class="tf-error" id="px-montant-e">{{ $message }}</span>@enderror
                                    </div>
                                    <div class="tf-field"><label for="px-min">Quantité minimale de commande</label><input id="px-min" name="quantite_minimale" inputmode="decimal" value="{{ old('quantite_minimale') }}"></div>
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
@endpush
