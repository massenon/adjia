@extends('admin.master', ['menu' => 'ventes', 'submenu' => 'facturation'])
@section('title', $title)
@php
    $d = $document;
    $segment = ['devis' => 'devis', 'facture' => 'factures', 'avoir' => 'avoirs'][$d->type];
    $action = $d->exists ? route('admin.facturation.documents.update', $d) : route('admin.facturation.documents.store', $segment);
    $v = fn (string $champ, $defaut = '') => old($champ, $d->{$champ} ?? $defaut);
    $date = fn (string $champ) => old($champ, $d->{$champ}?->format('Y-m-d'));
@endphp
@section('content')
    @include('admin.pages.facturation._nav', ['titre' => $title, 'actif' => $segment])

    @isset($sources)
        @if ($sources)
            <section class="adm-card mb-30" aria-labelledby="sources-titre">
                <h2 class="adm-card__title" id="sources-titre">Pré-remplir depuis une source (facultatif)</h2>
                <p class="text-muted">Les données sont copiées dans un brouillon que vous pouvez ensuite modifier librement.</p>
                <div class="fact-sources">
                    @if (isset($sources['opportunites']))
                        <form method="post" id="depuis-opportunite" data-action-modele="{{ route('admin.facturation.depuis.opportunite', '__ID__') }}">
                            @csrf
                            <div class="tf-field"><label for="src-opp">Opportunité du CRM</label>
                                <select id="src-opp" data-source-select required>
                                    <option value="">Choisir une opportunité</option>
                                    @foreach ($sources['opportunites'] as $o)<option value="{{ $o->id }}">{{ $o->client?->nom }} : {{ $o->titre }}</option>@endforeach
                                </select></div>
                            <button class="tf-btn btn-stroke btn-sm" type="submit">Créer le devis</button>
                        </form>
                        <form method="post" id="depuis-demande" data-action-modele="{{ route('admin.facturation.depuis.demande', '__ID__') }}">
                            @csrf
                            <div class="tf-field"><label for="src-dem">Demande de devis du site</label>
                                <select id="src-dem" data-source-select required>
                                    <option value="">Choisir une demande</option>
                                    @foreach ($sources['demandes'] as $o)<option value="{{ $o->id }}">{{ $o->created_at->format('d/m/Y') }} : {{ $o->client?->nom ?? 'Client inconnu' }}, {{ $o->produit ?: \App\Support\Quote\QuoteServices::label($o->service) }}</option>@endforeach
                                </select></div>
                            <button class="tf-btn btn-stroke btn-sm" type="submit">Créer le devis</button>
                        </form>
                        <form method="post" id="depuis-produit" data-action-modele="{{ route('admin.facturation.depuis.produit', '__ID__') }}">
                            @csrf
                            <div class="tf-field"><label for="src-prod">Produit du catalogue</label>
                                <select id="src-prod" data-source-select data-recherche="{{ route('admin.facturation.recherche.produits') }}" required style="width:100%"></select></div>
                            <button class="tf-btn btn-stroke btn-sm" type="submit">Créer le devis</button>
                        </form>
                    @endif
                    @if (isset($sources['commandes']))
                        <form method="post" id="depuis-commande" data-action-modele="{{ route('admin.facturation.depuis.commande', '__ID__') }}">
                            @csrf
                            <div class="tf-field"><label for="src-cmd">Commande de la boutique (sans facture)</label>
                                <select id="src-cmd" data-source-select required>
                                    <option value="">Choisir une commande</option>
                                    @foreach ($sources['commandes'] as $o)<option value="{{ $o->id }}">n° {{ $o->Order_Number ?: $o->id }} · {{ $o->created_at?->format('d/m/Y') }} · {{ \App\Support\Facturation\Money::fcfa((int) round($o->Grand_Total)) }}</option>@endforeach
                                </select></div>
                            <button class="tf-btn btn-stroke btn-sm" type="submit">Créer la facture pro forma</button>
                        </form>
                    @endif
                </div>
            </section>
        @endif
    @endisset

    @if ($errors->any())
        <div class="adm-alert adm-alert--danger mb-30" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i>
            <span>Le formulaire contient des erreurs : corrigez les champs signalés.</span></div>
    @endif

    <form method="post" action="{{ $action }}" id="fact-form" novalidate
          data-tva-actif="{{ $tvaActive ? '1' : '0' }}" data-taux-defaut="{{ $tauxDefaut }}"
          data-recherche-clients="{{ route('admin.facturation.recherche.clients') }}"
          data-recherche-produits="{{ route('admin.facturation.recherche.produits') }}">
        @csrf
        @if ($d->exists) @method('PUT') @endif

        <div class="fact-grid mb-30">
            <section class="adm-card span-6" aria-labelledby="client-titre">
                <h2 class="adm-card__title" id="client-titre">Client</h2>
                <div class="tf-field">
                    <label for="client_id">Client du CRM (facultatif)</label>
                    <select id="client_id" name="client_id" style="width:100%" data-client-select>
                        @if ($v('client_id'))<option value="{{ $v('client_id') }}" selected>{{ $v('client_nom') }}</option>@endif
                    </select>
                    <span class="tf-hint">Choisir un client remplit les champs ci-dessous. Ils sont copiés dans le document et figés à l’émission.</span>
                </div>
                @foreach ([['client_nom', 'Nom du client *', true, 150], ['client_entreprise', 'Entreprise', false, 150], ['client_adresse', 'Adresse', false, 255], ['client_email', 'E-mail', false, 191], ['client_telephone', 'Téléphone / WhatsApp', false, 30], ['client_ifu', 'IFU du client (entreprise assujettie)', false, 40]] as [$champ, $libelle, $requis, $max])
                    <div class="tf-field">
                        <label for="{{ $champ }}">{{ $libelle }}</label>
                        <input id="{{ $champ }}" name="{{ $champ }}" value="{{ $v($champ) }}" maxlength="{{ $max }}" @if ($requis) required @endif @if ($errors->has($champ)) aria-invalid="true" aria-describedby="{{ $champ }}-e" @endif @if ($champ === 'client_email') type="email" @endif>
                        @error($champ)<span class="tf-error" id="{{ $champ }}-e">{{ $message }}</span>@enderror
                    </div>
                @endforeach
            </section>

            <section class="adm-card span-6" aria-labelledby="doc-titre">
                <h2 class="adm-card__title" id="doc-titre">{{ $d->libelleType() }}</h2>
                <div class="tf-field">
                    <label for="objet">Objet</label>
                    <input id="objet" name="objet" value="{{ $v('objet') }}" maxlength="190" placeholder="Ex. Enseigne lumineuse et pose">
                </div>
                @if ($d->estDevis())
                    <div class="tf-field">
                        <label for="validite_jusqu_au">Valable jusqu’au</label>
                        <input id="validite_jusqu_au" type="date" name="validite_jusqu_au" value="{{ $date('validite_jusqu_au') }}">
                        <span class="tf-hint">Laissez vide pour appliquer la durée de validité des paramètres.</span>
                    </div>
                @else
                    <div class="tf-field">
                        <label for="date_echeance">Échéance de paiement</label>
                        <input id="date_echeance" type="date" name="date_echeance" value="{{ $date('date_echeance') }}">
                        <span class="tf-hint">Laissez vide pour appliquer le délai des paramètres.</span>
                    </div>
                @endif
                <div class="tf-field">
                    <label for="conditions">{{ $d->estDevis() ? 'Conditions du devis' : 'Conditions de paiement' }}</label>
                    <textarea id="conditions" name="conditions" rows="3" maxlength="3000">{{ $v('conditions') }}</textarea>
                </div>
                <div class="tf-field">
                    <label for="notes">Notes (visibles sur le document)</label>
                    <textarea id="notes" name="notes" rows="3" maxlength="3000">{{ $v('notes') }}</textarea>
                </div>
            </section>
        </div>

        <section class="adm-card mb-30 {{ $tvaActive ? '' : 'fact-sans-tva' }}" aria-labelledby="lignes-titre" id="fact-lignes-zone">
            <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
                <h2 class="adm-card__title mb-0" id="lignes-titre">Lignes</h2>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <label for="ajout-produit" class="adm-sr-only">Ajouter un produit du catalogue</label>
                    <select id="ajout-produit" style="min-width:260px" data-ajout-produit></select>
                    <button type="button" class="tf-btn btn-stroke btn-sm" data-ajouter-ligne><i class="fas fa-plus" aria-hidden="true"></i> Ajouter une ligne</button>
                </div>
            </div>
            @if (! $tvaActive)<p class="adm-note mb-3">La TVA est désactivée dans les paramètres : ce document est émis sans TVA.</p>@endif
            @error('lignes')<p class="tf-error" role="alert">{{ $message }}</p>@enderror

            <div class="fact-lignes-tete" aria-hidden="true">
                <span>Désignation</span><span>Qté</span><span>Unité</span><span>Prix unitaire HT</span><span>Remise %</span><span class="fact-col-tva">TVA %</span><span class="fact-num">Total HT</span><span></span>
            </div>
            <div id="fact-lignes">
                @foreach ($lignes as $i => $l)
                    @include('admin.pages.facturation._ligne', ['i' => $i, 'l' => $l, 'erreurs' => $errors])
                @endforeach
            </div>
            <template id="fact-ligne-modele">
                @include('admin.pages.facturation._ligne', ['i' => '__I__', 'l' => ['quantite' => '1', 'unite' => 'unité', 'remise' => '0', 'tva_taux' => $tauxDefaut], 'erreurs' => new \Illuminate\Support\MessageBag()])
            </template>

            <div class="fact-totaux mt-3" aria-label="Totaux calculés">
                <dl id="fact-totaux" aria-live="polite">
                    <div class="fact-ligne-total" data-bloc-remise hidden><dt>Remises</dt><dd data-t="remise">0</dd></div>
                    <div class="fact-ligne-total"><dt>Total HT</dt><dd data-t="ht">0</dd></div>
                    <div data-t="tva"></div>
                    <div class="fact-ligne-total ttc"><dt>{{ $tvaActive ? 'Total TTC' : 'Total à payer' }}</dt><dd data-t="ttc">0</dd></div>
                </dl>
                <p class="text-muted small mt-2">Aperçu : le serveur recalcule et vérifie tous les montants à l’enregistrement.</p>
            </div>
        </section>

        <div class="fact-bar">
            <a class="tf-btn btn-stroke" href="{{ $d->exists ? route('admin.facturation.documents.show', $d) : route('admin.facturation.documents.index', $segment) }}">Annuler</a>
            <button type="submit" class="tf-btn btn-primary" data-enregistrer>Enregistrer le brouillon</button>
        </div>
    </form>
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/facturation/editor.js') }}"></script>
@endpush
