@extends('admin.master', ['menu' => 'comptabilite', 'submenu' => 'compta-depenses'])
@section('title', $title)
@php
    use App\Support\Facturation\Money;
    $ouvrirDepense = $errors->hasAny(['date_depense', 'libelle', 'compte', 'montant_ttc', 'tva_taux', 'mode', 'fournisseur_id', 'reference', 'justificatif']);
    $ouvrirReglement = $errors->hasAny(['reglement', 'montant', 'date_reglement']);
@endphp
@section('content')
    @include('admin.pages.compta._nav', ['titre' => $title, 'actif' => 'depenses'])

    <div class="bg-style p-3 mb-30">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <p class="mb-0 text-muted">Loyer, électricité, transport, salaires… Chaque dépense génère automatiquement son écriture comptable.</p>
            @can('compta-saisir')
                <div class="cpt-actions">
                    <button type="button" class="tf-btn btn-stroke btn-sm" data-bs-toggle="modal" data-bs-target="#modal-reglement">Régler un fournisseur</button>
                    <button type="button" class="tf-btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal-depense"><i class="fas fa-plus" aria-hidden="true"></i> Nouvelle dépense</button>
                </div>
            @endcan
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle cpt-table">
                <caption class="adm-sr-only">Dépenses enregistrées</caption>
                <thead><tr><th scope="col">Date</th><th scope="col">Libellé</th><th scope="col" class="d-none d-md-table-cell">Compte</th><th scope="col" class="d-none d-lg-table-cell">Règlement</th><th scope="col" class="cpt-num">TTC</th><th scope="col" class="cpt-num d-none d-md-table-cell">dont TVA</th><th scope="col">Écriture</th><th scope="col"><span class="adm-sr-only">Justificatif</span></th></tr></thead>
                <tbody>
                    @forelse ($depenses as $d)
                        @php $e = $ecritures[$d->id] ?? null; @endphp
                        <tr>
                            <td>{{ $d->date_depense->format('d/m/Y') }}</td>
                            <td>{{ $d->libelle }}@if ($d->fournisseur)<div class="small text-muted">{{ $d->fournisseur->raison_sociale }}</div>@endif</td>
                            <td class="d-none d-md-table-cell"><span class="cpt-code">{{ $d->compte->code }}</span> {{ $d->compte->libelle }}</td>
                            <td class="d-none d-lg-table-cell">{{ $d->libelleMode() }}</td>
                            <td class="cpt-num">{{ Money::fcfa($d->montant_ttc) }}</td>
                            <td class="cpt-num d-none d-md-table-cell">{{ $d->montant_tva ? Money::fcfa($d->montant_tva) : '—' }}</td>
                            <td>@if ($e)<a href="{{ route('admin.compta.ecritures.show', $e->id) }}"><span class="adm-badge {{ $e->statut === 'validee' ? 'adm-badge--success' : 'adm-badge--warning' }}">{{ $e->numero ?? 'Brouillon' }}</span></a>@endif</td>
                            <td class="text-end">@if ($d->justificatif)<a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.compta.depenses.justificatif', $d) }}">Justificatif<span class="adm-sr-only"> de {{ $d->libelle }}</span></a>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="cpt-vide">Aucune dépense enregistrée.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $depenses->links('pagination::bootstrap-4') }}
    </div>

    @can('compta-saisir')
        <div class="modal fade" id="modal-depense" tabindex="-1" aria-labelledby="modal-depense-titre" aria-hidden="true" @if ($ouvrirDepense) data-ouvrir-erreur @endif>
            <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header"><h2 class="modal-title h5" id="modal-depense-titre">Nouvelle dépense</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
                    <form method="post" action="{{ route('admin.compta.depenses.store') }}" enctype="multipart/form-data" novalidate>
                        @csrf
                        <div class="modal-body">
                            <div class="cpt-modal-cols">
                                <section aria-labelledby="dp-quoi">
                                    <h3 class="h6 mb-3" id="dp-quoi">Quoi et combien</h3>
                                    <div class="tf-field"><label for="dp-date">Date *</label>
                                        <input id="dp-date" type="date" name="date_depense" value="{{ old('date_depense', today()->format('Y-m-d')) }}" max="{{ today()->format('Y-m-d') }}" required @error('date_depense') aria-invalid="true" aria-describedby="dp-date-e" @enderror>
                                        @error('date_depense')<span class="tf-error" id="dp-date-e">{{ $message }}</span>@enderror</div>
                                    <div class="tf-field"><label for="dp-libelle">Ce qui a été payé *</label>
                                        <input id="dp-libelle" name="libelle" value="{{ old('libelle') }}" maxlength="190" required placeholder="Ex. Loyer de l’atelier, novembre" @error('libelle') aria-invalid="true" aria-describedby="dp-libelle-e" @enderror>
                                        @error('libelle')<span class="tf-error" id="dp-libelle-e">{{ $message }}</span>@enderror</div>
                                    <div class="tf-field"><label for="dp-compte">Compte de charge (classe 6) *</label>
                                        <input id="dp-compte" name="compte" value="{{ old('compte') }}" list="dp-liste-comptes" autocomplete="off" required placeholder="Ex. 6226 ou loyer" data-recherche="{{ route('admin.compta.recherche.comptes', ['classe' => 6]) }}" @error('compte') aria-invalid="true" aria-describedby="dp-compte-e" @enderror>
                                        <datalist id="dp-liste-comptes"></datalist>
                                        @error('compte')<span class="tf-error" id="dp-compte-e">{{ $message }}</span>@enderror
                                        <span class="tf-hint">Tapez le code (6226 loyers, 6052 électricité, 6611 salaires…) ou un mot du libellé.</span></div>
                                    <div class="tf-field"><label for="dp-ttc">Montant payé, TVA comprise (FCFA) *</label>
                                        <input id="dp-ttc" name="montant_ttc" inputmode="numeric" value="{{ old('montant_ttc') }}" required @error('montant_ttc') aria-invalid="true" aria-describedby="dp-ttc-e" @enderror>
                                        @error('montant_ttc')<span class="tf-error" id="dp-ttc-e">{{ $message }}</span>@enderror</div>
                                    <div class="tf-field mb-0"><label for="dp-tva">TVA déductible (%)</label>
                                        <input id="dp-tva" name="tva_taux" inputmode="decimal" value="{{ old('tva_taux', '0') }}" @error('tva_taux') aria-invalid="true" aria-describedby="dp-tva-e" @enderror>
                                        @error('tva_taux')<span class="tf-error" id="dp-tva-e">{{ $message }}</span>@enderror
                                        <span class="tf-hint">0 si la facture n’a pas de TVA. Le taux habituel de votre entreprise est {{ $tauxDefaut }} % : <button type="button" class="btn btn-link p-0" data-remplir="#dp-tva" data-valeur="{{ $tauxDefaut }}">l’utiliser</button>.</span></div>
                                </section>
                                <section aria-labelledby="dp-comment">
                                    <h3 class="h6 mb-3" id="dp-comment">Comment c’est réglé</h3>
                                    <div class="tf-field"><label for="dp-mode">Mode de règlement *</label>
                                        <select id="dp-mode" name="mode" required @error('mode') aria-invalid="true" aria-describedby="dp-mode-e" @enderror><option value="">Choisir</option>@foreach ($modes as $cle => $libelle)<option value="{{ $cle }}" @selected(old('mode') === $cle)>{{ $libelle }}</option>@endforeach</select>
                                        @error('mode')<span class="tf-error" id="dp-mode-e">{{ $message }}</span>@enderror</div>
                                    <div class="tf-field"><label for="dp-fournisseur">Fournisseur (obligatoire si « à payer plus tard »)</label>
                                        <select id="dp-fournisseur" name="fournisseur_id"><option value="">Aucun</option>@foreach ($fournisseurs as $f)<option value="{{ $f->id }}" {{ (string) old('fournisseur_id') === (string) $f->id ? 'selected' : '' }}>{{ $f->raison_sociale }}</option>@endforeach</select>
                                        @error('fournisseur_id')<span class="tf-error">{{ $message }}</span>@enderror</div>
                                    <div class="tf-field"><label for="dp-ref">Référence de la pièce</label><input id="dp-ref" name="reference" value="{{ old('reference') }}" maxlength="120" placeholder="N° de facture, de reçu…"></div>
                                    <div class="tf-field"><label for="dp-justif">Justificatif (PDF, JPG ou PNG, 5 Mo max)</label>
                                        <input id="dp-justif" type="file" name="justificatif" accept=".pdf,.jpg,.jpeg,.png" @error('justificatif') aria-invalid="true" aria-describedby="dp-justif-e" @enderror>
                                        @error('justificatif')<span class="tf-error" id="dp-justif-e">{{ $message }}</span>@enderror
                                        <span class="tf-hint">Conservé dans un espace privé : seuls les utilisateurs autorisés peuvent le consulter.</span></div>
                                    <div class="tf-field mb-0"><label for="dp-notes">Note</label><input id="dp-notes" name="notes" value="{{ old('notes') }}" maxlength="255"></div>
                                </section>
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="tf-btn btn-stroke" data-bs-dismiss="modal">Annuler</button><button type="submit" class="tf-btn btn-primary">Enregistrer la dépense</button></div>
                    </form>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modal-reglement" tabindex="-1" aria-labelledby="modal-reglement-titre" aria-hidden="true" @if ($ouvrirReglement) data-ouvrir-erreur @endif>
            <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header"><h2 class="modal-title h5" id="modal-reglement-titre">Règlement d’un fournisseur</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
                    <form method="post" action="{{ route('admin.compta.reglements.store') }}" novalidate>
                        @csrf
                        <div class="modal-body">
                            <div class="cpt-modal-cols">
                                <section aria-labelledby="rg-aide">
                                    <h3 class="h6 mb-3" id="rg-aide">À savoir</h3>
                                    <div class="cpt-modal-resume"><p class="mb-0">Un règlement diminue ce que vous devez au fournisseur (compte 401) et réduit votre trésorerie. Lettrez-le ensuite avec la facture ou la réception concernée depuis la page Lettrage.</p></div>
                                    @error('reglement')<p class="tf-error mt-3" role="alert">{{ $message }}</p>@enderror
                                </section>
                                <section aria-labelledby="rg-form">
                                    <h3 class="h6 mb-3" id="rg-form">Règlement</h3>
                                    <div class="tf-field"><label for="rg-fournisseur">Fournisseur *</label>
                                        <select id="rg-fournisseur" name="fournisseur_id" required><option value="">Choisir</option>@foreach ($fournisseurs as $f)<option value="{{ $f->id }}" {{ (string) old('fournisseur_id') === (string) $f->id ? 'selected' : '' }}>{{ $f->raison_sociale }}</option>@endforeach</select>
                                        @error('fournisseur_id')<span class="tf-error">{{ $message }}</span>@enderror</div>
                                    <div class="tf-field"><label for="rg-montant">Montant (FCFA) *</label><input id="rg-montant" name="montant" inputmode="numeric" value="{{ old('montant') }}" required>@error('montant')<span class="tf-error">{{ $message }}</span>@enderror</div>
                                    <div class="tf-field"><label for="rg-date">Date *</label><input id="rg-date" type="date" name="date_reglement" value="{{ old('date_reglement', today()->format('Y-m-d')) }}" max="{{ today()->format('Y-m-d') }}" required>@error('date_reglement')<span class="tf-error">{{ $message }}</span>@enderror</div>
                                    <div class="tf-field"><label for="rg-mode">Mode *</label>
                                        <select id="rg-mode" name="mode" required><option value="">Choisir</option>@foreach (['especes', 'mobile_money', 'virement', 'carte', 'cheque'] as $m)<option value="{{ $m }}" @selected(old('mode') === $m)>{{ $modes[$m] }}</option>@endforeach</select>@error('mode')<span class="tf-error">{{ $message }}</span>@enderror</div>
                                    <div class="tf-field mb-0"><label for="rg-ref">Référence</label><input id="rg-ref" name="reference" value="{{ old('reference') }}" maxlength="120"></div>
                                </section>
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="tf-btn btn-stroke" data-bs-dismiss="modal">Annuler</button><button type="submit" class="tf-btn btn-primary">Enregistrer le règlement</button></div>
                    </form>
                </div>
            </div>
        </div>
    @endcan
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/facturation/facturation.js') }}"></script>
    <script src="{{ asset('backend/js/compta/compta.js') }}"></script>
    <script>
        document.querySelectorAll('[data-remplir]').forEach(function (b) {
            b.addEventListener('click', function () { var c = document.querySelector(b.dataset.remplir); c.value = b.dataset.valeur; c.focus(); });
        });
    </script>
@endpush
