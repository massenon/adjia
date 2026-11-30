@extends('admin.master', ['menu' => 'comptabilite', 'submenu' => 'compta-ecritures'])
@section('title', $title)
@php
    use App\Support\Facturation\Money;
    $e = $ecriture;
    $extournee = $e->extourne !== null;
    $source = match ($e->source_type) {
        'fact_document' => 'Facture pro forma ou avoir sur facture pro forma',
        'fact_paiement' => 'Paiement de facture pro forma',
        'stock_mouvement' => 'Réception d’achat (stock)',
        'caisse_mouvement' => 'Mouvement de caisse',
        'caisse_session' => 'Clôture de caisse',
        'compta_depense' => 'Dépense saisie',
        'compta_exercice' => 'Clôture ou ouverture d’exercice',
        'compta_ecriture' => 'Extourne',
        default => null,
    };
@endphp
@section('content')
    @include('admin.pages.compta._nav', ['titre' => $title, 'actif' => 'ecritures'])

    @if ($e->message)<p class="cpt-mention" role="note">À traiter : {{ $e->message }}</p>@endif

    <div class="cpt-fiche">
        <div>
            <section class="adm-card mb-3" aria-labelledby="lg-titre">
                <h2 class="adm-card__title" id="lg-titre">{{ $e->libelle }}</h2>
                <div class="table-responsive">
                    <table class="table align-middle cpt-table">
                        <caption class="adm-sr-only">Lignes de l’écriture</caption>
                        <thead><tr><th scope="col">Compte</th><th scope="col">Libellé</th><th scope="col">Tiers</th><th scope="col" class="cpt-num">Débit</th><th scope="col" class="cpt-num">Crédit</th><th scope="col">Lettre</th></tr></thead>
                        <tbody>
                            @foreach ($e->lignes as $l)
                                <tr>
                                    <td><span class="cpt-code">{{ $l->compte?->code ?? $l->compte_code_attendu ?? '?' }}</span><div class="small text-muted">{{ $l->compte?->libelle ?? 'Compte absent du plan' }}</div></td>
                                    <td>{{ $l->libelle }}</td><td>{{ $l->tiers_nom }}</td>
                                    <td class="cpt-num">{{ $l->debit ? Money::nombre($l->debit) : '' }}</td><td class="cpt-num">{{ $l->credit ? Money::nombre($l->credit) : '' }}</td>
                                    <td>{{ $l->lettrage_id ? '✓' : '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot><tr><td colspan="3">Total</td><td class="cpt-num">{{ Money::nombre($e->lignes->sum('debit')) }}</td><td class="cpt-num">{{ Money::nombre($e->lignes->sum('credit')) }}</td><td></td></tr></tfoot>
                    </table>
                </div>
            </section>
        </div>
        <aside>
            <section class="adm-card mb-3" aria-labelledby="inf-titre">
                <h2 class="adm-card__title" id="inf-titre">Informations</h2>
                <dl class="cpt-kv">
                    <dt>Statut</dt><dd><span class="adm-badge {{ $e->classeBadge() }}">{{ $e->libelleStatut() }}</span>@if ($extournee) <span class="adm-badge adm-badge--muted">Extournée</span>@endif</dd>
                    <dt>Numéro</dt><dd>{{ $e->numero ?? 'Attribué à la validation' }}</dd>
                    <dt>Journal</dt><dd>{{ $e->journal->code }} - {{ $e->journal->libelle }}</dd>
                    <dt>Date</dt><dd>{{ $e->date_ecriture->format('d/m/Y') }}</dd>
                    <dt>Exercice</dt><dd>{{ $e->exercice?->libelle ?? '—' }}</dd>
                    @if ($e->piece)<dt>Pièce</dt><dd>{{ $e->piece }}</dd>@endif
                    @if ($source)<dt>Origine</dt><dd>{{ $source }} (automatique)</dd>@endif
                    @if ($e->extourneDe)<dt>Extourne de</dt><dd><a href="{{ route('admin.compta.ecritures.show', $e->extourneDe) }}">{{ $e->extourneDe->numero }}</a></dd>@endif
                    @if ($e->extourne)<dt>Extournée par</dt><dd><a href="{{ route('admin.compta.ecritures.show', $e->extourne) }}">{{ $e->extourne->numero }}</a></dd>@endif
                </dl>
            </section>

            <section class="adm-card mb-3" aria-labelledby="act-titre">
                <h2 class="adm-card__title" id="act-titre">Actions</h2>
                <div class="cpt-actions flex-column align-items-stretch">
                    @can('update', $e)
                        <a class="tf-btn btn-stroke" href="{{ route('admin.compta.ecritures.edit', $e) }}">Modifier le brouillon</a>
                    @endcan
                    @can('validate', $e)
                        <form method="post" action="{{ route('admin.compta.ecritures.valider', $e) }}" data-confirmer="L’écriture recevra son numéro définitif et ne pourra plus être modifiée (correction par extourne)." data-confirmer-titre="Valider cette écriture ?" data-confirmer-bouton="Valider">@csrf<button class="tf-btn btn-primary w-100">Valider l’écriture</button></form>
                    @endcan
                    @can('delete', $e)
                        <form method="post" action="{{ route('admin.compta.ecritures.destroy', $e) }}" data-confirmer="Ce brouillon sera supprimé définitivement." data-confirmer-titre="Supprimer ce brouillon ?" data-confirmer-bouton="Supprimer" data-danger>@csrf @method('DELETE')<button class="tf-btn btn-danger w-100">Supprimer le brouillon</button></form>
                    @endcan
                    @can('reverse', $e)
                        <button type="button" class="tf-btn btn-stroke" data-bs-toggle="modal" data-bs-target="#modal-extourne">Extourner (annuler par écriture inverse)</button>
                    @endcan
                </div>
            </section>

            <section class="adm-card" aria-labelledby="aud-titre">
                <h2 class="adm-card__title" id="aud-titre">Journal d’audit</h2>
                @if ($audit->isNotEmpty())
                    <ul class="cpt-journal">
                        @foreach ($audit as $a)
                            <li><strong>{{ str_replace('_', ' ', $a->action) }}</strong>{{ $a->details ? ' : ' . $a->details : '' }}<time datetime="{{ $a->created_at->toIso8601String() }}">{{ $a->created_at->format('d/m/Y H:i') }} · {{ $a->utilisateur?->name ?? 'Système (automatique)' }}</time></li>
                        @endforeach
                    </ul>
                @else
                    <p class="cpt-vide">Aucun événement enregistré.</p>
                @endif
            </section>
        </aside>
    </div>

    @can('reverse', $e)
        <div class="modal fade" id="modal-extourne" tabindex="-1" aria-labelledby="modal-extourne-titre" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="modal-extourne-titre">Extourner l’écriture {{ $e->numero }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                    </div>
                    <form method="post" action="{{ route('admin.compta.ecritures.extourner', $e) }}" data-confirmer="Une écriture inverse sera créée et validée. Cette opération ne peut pas être annulée." data-confirmer-titre="Extourner cette écriture ?" data-confirmer-bouton="Extourner" data-danger>
                        @csrf
                        <div class="modal-body">
                            <div class="cpt-modal-cols">
                                <section aria-labelledby="ex-resume">
                                    <h3 class="h6 mb-3" id="ex-resume">Ce qui sera annulé</h3>
                                    <div class="cpt-modal-resume">
                                        <p class="mb-1"><strong>{{ $e->libelle }}</strong></p>
                                        <p class="mb-0">Montant : {{ Money::fcfa($e->total_debit) }} · {{ $e->lignes->count() }} ligne(s)</p>
                                    </div>
                                    <p class="tf-hint mt-3">L’écriture d’origine reste visible et intacte. L’extourne reprend les mêmes comptes avec les débits et crédits inversés.</p>
                                </section>
                                <section aria-labelledby="ex-form">
                                    <h3 class="h6 mb-3" id="ex-form">Écriture inverse</h3>
                                    <div class="tf-field"><label for="ex-date">Date de l’extourne</label><input id="ex-date" type="date" name="date" value="{{ today()->format('Y-m-d') }}"></div>
                                    <div class="tf-field mb-0"><label for="ex-motif">Motif</label><input id="ex-motif" name="motif" maxlength="120" placeholder="Ex. erreur de compte"></div>
                                </section>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="tf-btn btn-stroke" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" class="tf-btn btn-danger">Extourner</button>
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
