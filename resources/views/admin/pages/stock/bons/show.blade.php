@extends('admin.master')
@section('title', $title)
@php
    use App\Support\Facturation\Money;
    use App\Support\Stock\Qty;
    $f = $bon->fournisseur;
    $ouvrirReception = $errors->any() && old('quantites') !== null;
@endphp
@section('content')
    @include('admin.pages.stock._nav', ['titre' => $bon->reference(), 'actif' => 'bons'])

    <div class="fact-actions mb-3">
        <a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.stock.bons.index') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Retour aux bons</a>
        @can('update', $bon)<a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.stock.bons.edit', $bon) }}"><i class="fas fa-pen" aria-hidden="true"></i> Modifier</a>@endcan
        @can('issue', $bon)
            <form method="post" action="{{ route('admin.stock.bons.emettre', $bon) }}" data-confirmer="Émettre ce bon de commande ? Il recevra son numéro définitif et ne sera plus modifiable." data-confirmer-titre="Émettre le bon" data-confirmer-bouton="Émettre">
                @csrf<button type="submit" class="tf-btn btn-primary btn-sm"><i class="fas fa-check" aria-hidden="true"></i> Émettre le bon</button>
            </form>
        @endcan
        @can('receive', $bon)<button type="button" class="tf-btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modal-reception"><i class="fas fa-truck-ramp-box" aria-hidden="true"></i> Réceptionner</button>@endcan
        @can('send', $bon)
            <a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.stock.bons.pdf', [$bon, 'telecharger' => 1]) }}"><i class="fas fa-file-pdf" aria-hidden="true"></i> Télécharger le PDF</a>
            <form method="post" action="{{ route('admin.stock.bons.envoyer', $bon) }}" data-confirmer="Envoyer le bon de commande en PDF à {{ $f->email ?: 'ce fournisseur' }} ?" data-confirmer-titre="Envoyer par e-mail" data-confirmer-bouton="Envoyer">
                @csrf<button type="submit" class="tf-btn btn-stroke btn-sm" @disabled(! $f->email)><i class="fas fa-envelope" aria-hidden="true"></i> Envoyer par e-mail</button>
            </form>
            @if ($lienWhatsapp)<a class="tf-btn btn-stroke btn-sm" href="{{ $lienWhatsapp }}" target="_blank" rel="noopener"><i class="fab fa-whatsapp" aria-hidden="true"></i> WhatsApp<span class="adm-sr-only"> (s’ouvre dans un nouvel onglet)</span></a>@endif
        @endcan
        @can('cancel', $bon)
            <form method="post" action="{{ route('admin.stock.bons.annuler', $bon) }}" data-confirmer="Annuler ce bon de commande ? Cette action est définitive." data-confirmer-titre="Annuler le bon" data-confirmer-bouton="Annuler le bon" data-danger>
                @csrf<button type="submit" class="tf-btn btn-stroke btn-sm">Annuler le bon</button>
            </form>
        @endcan
        @can('delete', $bon)
            <form method="post" action="{{ route('admin.stock.bons.destroy', $bon) }}" data-confirmer="Supprimer ce brouillon ? Aucun numéro n’est consommé." data-confirmer-titre="Supprimer le brouillon" data-confirmer-bouton="Supprimer" data-danger>
                @csrf @method('DELETE')<button type="submit" class="tf-btn btn-danger btn-sm"><i class="fas fa-trash-alt" aria-hidden="true"></i> Supprimer</button>
            </form>
        @endcan
    </div>

    <div class="stk-grille-2 mb-30">
        <section class="adm-card" aria-labelledby="res-titre">
            <h2 class="adm-card__title" id="res-titre">Bon de commande</h2>
            <dl class="fact-kv">
                <dt>Statut</dt><dd><span class="adm-badge {{ $bon->classeBadge() }}">{{ $bon->libelleStatut() }}</span>@if ($bon->estEnRetard()) <span class="adm-badge adm-badge--danger">En retard</span>@endif</dd>
                <dt>Numéro</dt><dd>{{ $bon->numero ?? 'Attribué à l’émission' }}</dd>
                <dt>Émission</dt><dd>{{ $bon->date_emission?->format('d/m/Y') ?? '—' }}</dd>
                <dt>Livraison souhaitée</dt><dd>{{ $bon->date_livraison_prevue?->format('d/m/Y') ?? '—' }}</dd>
                <dt>Livrer à</dt><dd>{{ $bon->emplacement?->nom ?? '—' }}</dd>
                <dt>Total</dt><dd><strong>{{ Money::fcfa($bon->total) }}</strong></dd>
            </dl>
        </section>
        <section class="adm-card" aria-labelledby="four-titre">
            <h2 class="adm-card__title" id="four-titre">Fournisseur</h2>
            <dl class="fact-kv">
                <dt>Société</dt><dd><a href="{{ route('admin.stock.fournisseurs.show', $f) }}">{{ $f->raison_sociale }}</a></dd>
                <dt>Contact</dt><dd>{{ $f->contact ?: '—' }}</dd>
                <dt>E-mail</dt><dd>{{ $f->email ?: '—' }}</dd>
                <dt>Téléphone</dt><dd>{{ $f->whatsapp ?: ($f->telephone ?: '—') }}</dd>
                <dt>Paiement</dt><dd>{{ $f->conditions_paiement ?: '—' }}</dd>
            </dl>
            @if (! $f->email && $bon->numero)<p class="adm-note mt-3">Aucune adresse e-mail pour ce fournisseur : ajoutez-la à sa fiche pour envoyer le bon par e-mail.</p>@endif
        </section>
    </div>

    <section class="adm-card mb-30" aria-labelledby="lignes-titre">
        <h2 class="adm-card__title" id="lignes-titre">Lignes</h2>
        <div class="table-responsive">
            <table class="table fact-table align-middle">
                <caption class="adm-sr-only">Lignes du bon de commande</caption>
                <thead><tr><th scope="col">Article</th><th scope="col" class="fact-num">Commandé</th><th scope="col" class="fact-num">Reçu</th><th scope="col" class="fact-num">Reste</th><th scope="col" class="fact-num">Prix unitaire</th><th scope="col" class="fact-num">Total</th></tr></thead>
                <tbody>
                    @foreach ($bon->lignes as $l)
                        <tr>
                            <td><a href="{{ route('admin.stock.articles.show', $l->article_id) }}">{{ $l->designation }}</a>@if ((float) $l->coefficient !== 1.0)<div class="small text-muted">1 {{ $l->unite }} = {{ Qty::format($l->coefficient) }} {{ $l->article->uniteStock->symbole }}</div>@endif</td>
                            <td class="fact-num">{{ Qty::format($l->quantite_commandee) }} {{ $l->unite }}</td>
                            <td class="fact-num">{{ Qty::format($l->quantite_recue) }}</td>
                            <td class="fact-num">{{ Qty::format($l->reste()) }}</td>
                            <td class="fact-num">{{ Money::fcfa($l->prix_unitaire) }}</td>
                            <td class="fact-num">{{ Money::fcfa($l->total_ligne) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot><tr><th scope="row" colspan="5" class="fact-num">Total</th><td class="fact-num"><strong>{{ Money::fcfa($bon->total) }}</strong></td></tr></tfoot>
            </table>
        </div>
        @if ($bon->conditions)<h3 class="h6 mt-3">Conditions</h3><p class="mb-0" style="white-space:pre-line">{{ $bon->conditions }}</p>@endif
        @if ($bon->notes)<h3 class="h6 mt-3">Notes</h3><p class="mb-0" style="white-space:pre-line">{{ $bon->notes }}</p>@endif
    </section>

    @if ($bon->numero)
        <section class="adm-card mb-30" aria-labelledby="pdf-titre">
            <h2 class="adm-card__title" id="pdf-titre">Aperçu du PDF</h2>
            <iframe class="stk-apercu" title="Aperçu du PDF du bon de commande {{ $bon->numero }}" src="{{ route('admin.stock.bons.pdf', $bon) }}"></iframe>
        </section>
    @endif

    @can('receive', $bon)
        <div class="modal fade" id="modal-reception" tabindex="-1" aria-labelledby="modal-reception-titre" aria-hidden="true" @if ($ouvrirReception) data-ouvrir-erreur @endif>
            <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="modal-reception-titre">Réceptionner {{ $bon->numero }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                    </div>
                    <form method="post" action="{{ route('admin.stock.bons.recevoir', $bon) }}" novalidate>
                        @csrf
                        <input type="hidden" name="jeton" value="{{ old('jeton', $jeton) }}">
                        <div class="modal-body">
                            <div class="fact-modal-cols">
                                <section aria-labelledby="rec-ou">
                                    <h3 class="h6 mb-3" id="rec-ou">Réception</h3>
                                    <div class="tf-field">
                                        <label for="rec-emplacement">Emplacement de réception *</label>
                                        <select id="rec-emplacement" name="emplacement_id" required @error('emplacement_id') aria-invalid="true" aria-describedby="rec-emplacement-e" @enderror>
                                            @foreach ($emplacements as $e)<option value="{{ $e->id }}" @selected((int) old('emplacement_id', $bon->emplacement_id ?? ($emplacements->firstWhere('par_defaut', true)->id ?? 0)) === $e->id)>{{ $e->nom }}</option>@endforeach
                                        </select>
                                        @error('emplacement_id')<span class="tf-error" id="rec-emplacement-e">{{ $message }}</span>@enderror
                                    </div>
                                    <p class="adm-note">Saisissez ce qui est réellement arrivé : une réception partielle est possible, le bon reste ouvert pour le reste. Chaque ligne reçue crée une entrée de stock au prix du bon, met à jour le coût moyen pondéré et le dernier prix d’achat.</p>
                                    @error('quantites')<p class="tf-error" role="alert">{{ $message }}</p>@enderror
                                    @error('statut')<p class="tf-error" role="alert">{{ $message }}</p>@enderror
                                </section>
                                <section aria-labelledby="rec-qte">
                                    <h3 class="h6 mb-3" id="rec-qte">Quantités reçues</h3>
                                    @foreach ($bon->lignes as $l)
                                        @if (Qty::estPositif($l->reste()))
                                            <div class="tf-field">
                                                <label for="rec-{{ $l->id }}">{{ $l->designation }} <span class="text-muted">(reste {{ Qty::format($l->reste()) }} {{ $l->unite }})</span></label>
                                                <input id="rec-{{ $l->id }}" name="quantites[{{ $l->id }}]" inputmode="decimal" value="{{ old('quantites.' . $l->id) }}" placeholder="0" @error('quantites.' . $l->id) aria-invalid="true" aria-describedby="rec-{{ $l->id }}-e" @enderror>
                                                @error('quantites.' . $l->id)<span class="tf-error" id="rec-{{ $l->id }}-e">{{ $message }}</span>@enderror
                                            </div>
                                        @endif
                                    @endforeach
                                </section>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="tf-btn btn-stroke" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" class="tf-btn btn-primary">Enregistrer la réception</button>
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
