@extends('admin.master', ['menu' => 'ventes', 'submenu' => 'facturation'])
@section('title', $title)
@php
    $d = $document;
    $segment = ['devis' => 'devis', 'facture' => 'factures', 'avoir' => 'avoirs'][$d->type];
    $post = fn (string $route, array $params = []) => route('admin.facturation.documents.' . $route, [$d] + $params);
@endphp
@section('content')
    @include('admin.pages.facturation._nav', ['titre' => $d->libelleType() . ' ' . $d->reference(), 'actif' => $segment])

    <div class="fact-actions mb-30">
        <span class="adm-badge {{ $d->classeBadge() }}">{{ $d->libelleStatut() }}</span>
        @if ($d->estEnRetard())<span class="adm-badge adm-badge--danger">En retard depuis le {{ $d->date_echeance->format('d/m/Y') }}</span>@endif

        @can('update', $d)
            <a class="tf-btn btn-stroke btn-sm" href="{{ $post('edit') }}"><i class="fas fa-pen" aria-hidden="true"></i> Modifier</a>
        @endcan
        @can('issue', $d)
            <form method="post" action="{{ $post('emettre') }}" data-confirmer="{{ $d->estDevis() ? 'Finaliser ce devis ? Il recevra son numéro définitif et ne sera plus modifiable.' : 'Émettre ce document ? Il recevra son numéro définitif et ne pourra plus être modifié ni supprimé (correction par avoir uniquement).' }}" data-confirmer-titre="{{ $d->estDevis() ? 'Finaliser le devis' : 'Émettre le document' }}" data-confirmer-bouton="{{ $d->estDevis() ? 'Finaliser' : 'Émettre' }}">
                @csrf<button type="submit" class="tf-btn btn-primary btn-sm"><i class="fas fa-check" aria-hidden="true"></i> {{ $d->estDevis() ? 'Finaliser le devis' : 'Émettre' }}</button>
            </form>
        @endcan
        @can('pay', $d)
            <button type="button" class="tf-btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal-paiement"><i class="fas fa-coins" aria-hidden="true"></i> Enregistrer un paiement</button>
        @endcan
        @can('credit', $d)
            <button type="button" class="tf-btn btn-stroke btn-sm" data-bs-toggle="modal" data-bs-target="#modal-avoir"><i class="fas fa-rotate-left" aria-hidden="true"></i> Créer un avoir</button>
        @endcan
        @can('convert', $d)
            <form method="post" action="{{ $post('convertir') }}">@csrf<button type="submit" class="tf-btn btn-primary btn-sm"><i class="fas fa-file-invoice" aria-hidden="true"></i> Convertir en facture</button></form>
        @endcan
        @can('decide', $d)
            <form method="post" action="{{ $post('decision', ['decision' => 'accepte']) }}" data-confirmer="Marquer ce devis comme accepté par le client ?" data-confirmer-bouton="Marquer accepté">@csrf<button type="submit" class="tf-btn btn-success btn-sm">Marquer accepté</button></form>
            <form method="post" action="{{ $post('decision', ['decision' => 'refuse']) }}" data-confirmer="Marquer ce devis comme refusé ?" data-confirmer-bouton="Marquer refusé">@csrf<button type="submit" class="tf-btn btn-stroke btn-sm">Marquer refusé</button></form>
        @endcan
        @can('send', $d)
            @if ($d->client_email)
                <form method="post" action="{{ $post('envoyer') }}" data-confirmer="Envoyer le PDF à {{ $d->client_email }} ?" data-confirmer-bouton="Envoyer">@csrf<button type="submit" class="tf-btn btn-stroke btn-sm"><i class="fas fa-envelope" aria-hidden="true"></i> Envoyer par e-mail</button></form>
            @endif
            @if ($lienWhatsapp)
                <a class="tf-btn btn-stroke btn-sm" href="{{ $lienWhatsapp }}" target="_blank" rel="noopener noreferrer"><i class="fab fa-whatsapp" aria-hidden="true"></i> Envoyer sur WhatsApp<span class="adm-sr-only"> (nouvel onglet)</span></a>
            @endif
        @endcan
        @if ($d->estFacture() && in_array($d->statut, ['emise', 'partiellement_payee'], true) && $d->solde() > 0)
            @can('send', $d)
                <div class="dropdown">
                    <button class="tf-btn btn-stroke btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="fas fa-bell" aria-hidden="true"></i> Relancer</button>
                    <ul class="dropdown-menu">
                        <li><form method="post" action="{{ $post('relancer', ['canal' => 'email']) }}">@csrf<button class="dropdown-item" type="submit">Rappel par e-mail</button></form></li>
                        <li><form method="post" action="{{ $post('relancer', ['canal' => 'whatsapp']) }}">@csrf<button class="dropdown-item" type="submit">Relance CRM : WhatsApp</button></form></li>
                        <li><form method="post" action="{{ $post('relancer', ['canal' => 'appel']) }}">@csrf<button class="dropdown-item" type="submit">Relance CRM : appel</button></form></li>
                    </ul>
                </div>
            @endcan
        @endif
        <a class="tf-btn btn-stroke btn-sm" href="{{ $post('pdf') }}" target="_blank" rel="noopener"><i class="fas fa-file-pdf" aria-hidden="true"></i> Voir le PDF<span class="adm-sr-only"> (nouvel onglet)</span></a>
        <a class="tf-btn btn-stroke btn-sm" href="{{ $post('pdf', ['telecharger' => 1]) }}"><i class="fas fa-download" aria-hidden="true"></i> Télécharger</a>
        <button type="button" class="tf-btn btn-stroke btn-sm" data-imprimer><i class="fas fa-print" aria-hidden="true"></i> Imprimer</button>
        @can('create', \App\Models\Facturation\Document::class)
            @unless ($d->estAvoir())
                <form method="post" action="{{ $post('dupliquer') }}">@csrf<button type="submit" class="tf-btn btn-stroke btn-sm"><i class="fas fa-copy" aria-hidden="true"></i> Dupliquer</button></form>
            @endunless
        @endcan
        @can('delete', $d)
            <form method="post" action="{{ $post('destroy') }}" data-confirmer="Supprimer définitivement ce brouillon ?" data-confirmer-bouton="Supprimer" data-danger>@csrf @method('DELETE')<button type="submit" class="tf-btn btn-danger btn-sm"><i class="fas fa-trash-alt" aria-hidden="true"></i> Supprimer</button></form>
        @endcan
    </div>

    <div class="fact-fiche">
        <div>
            <section class="adm-card mb-30" aria-labelledby="apercu-titre">
                <h2 class="adm-card__title" id="apercu-titre">Contenu du document</h2>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <h3 class="h6 text-muted mb-1">Émetteur</h3>
                        <strong>{{ $societe['raison_sociale'] ?? '' }}</strong><br>
                        @if (! empty($societe['adresse'])){{ $societe['adresse'] }}<br>@endif
                        @if (! empty($societe['ifu']))IFU : {{ $societe['ifu'] }}@else<span class="text-muted">IFU non renseigné (Facturation, Paramètres)</span>@endif
                    </div>
                    <div class="col-md-6">
                        <h3 class="h6 text-muted mb-1">Client</h3>
                        <strong>{{ $d->client_nom }}</strong><br>
                        @if ($d->client_entreprise){{ $d->client_entreprise }}<br>@endif
                        @if ($d->client_adresse){{ $d->client_adresse }}<br>@endif
                        @if ($d->client_telephone){{ $d->client_telephone }}<br>@endif
                        @if ($d->client_email){{ $d->client_email }}@endif
                    </div>
                </div>
                @if ($d->objet)<p><strong>Objet :</strong> {{ $d->objet }}</p>@endif
                @if ($d->estAvoir() && $d->motif)<p><strong>Motif :</strong> {{ $d->motif }}</p>@endif
                <div class="table-responsive">
                    <table class="table align-middle fact-table">
                        <caption class="adm-sr-only">Lignes du document</caption>
                        <thead><tr><th scope="col">Désignation</th><th scope="col" class="fact-num">Qté</th><th scope="col" class="fact-num">Prix unitaire HT</th>@if ($avecRemise)<th scope="col" class="fact-num">Remise</th>@endif @if ($d->tva_active)<th scope="col" class="fact-num">TVA</th>@endif<th scope="col" class="fact-num">Total HT</th></tr></thead>
                        <tbody>
                            @foreach ($lignes as $l)
                                <tr>
                                    <td>{{ $l['designation'] }}@if ($l['description'])<div class="small text-muted">{!! nl2br(e($l['description'])) !!}</div>@endif</td>
                                    <td class="fact-num">{{ $l['quantite'] }} {{ $l['unite'] }}</td>
                                    <td class="fact-num">{{ $l['prix_unitaire'] }}</td>
                                    @if ($avecRemise)<td class="fact-num">{{ $l['remise'] }}</td>@endif
                                    @if ($d->tva_active)<td class="fact-num">{{ $l['tva'] }}</td>@endif
                                    <td class="fact-num">{{ $l['total_ht'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="fact-totaux">
                    <dl>
                        @if ($avecRemise)<div class="fact-ligne-total"><dt>Remises</dt><dd>- {{ $montants['remise_total'] }}</dd></div>@endif
                        <div class="fact-ligne-total"><dt>Total HT</dt><dd>{{ $montants['total_ht'] }}</dd></div>
                        @if ($d->tva_active)
                            @foreach ($tva as $t)<div class="fact-ligne-total"><dt>TVA {{ $t['taux'] }}</dt><dd>{{ $t['montant'] }}</dd></div>@endforeach
                        @endif
                        <div class="fact-ligne-total ttc"><dt>{{ $d->tva_active ? 'Total TTC' : 'Total à payer' }}</dt><dd>{{ $montants['total_ttc'] }}</dd></div>
                        @if ($d->estFacture() && ! $d->estBrouillon())
                            @if ($d->montant_avoirs > 0)<div class="fact-ligne-total"><dt>Avoirs émis</dt><dd>- {{ $montants['avoirs'] }}</dd></div>@endif
                            @if ($d->montant_paye > 0)<div class="fact-ligne-total"><dt>Déjà réglé</dt><dd>- {{ $montants['paye'] }}</dd></div>@endif
                            <div class="fact-ligne-total"><dt><strong>{{ $d->solde() < 0 ? 'Trop-perçu à rembourser' : 'Reste à payer' }}</strong></dt><dd><strong>{{ $d->solde() < 0 ? \App\Support\Facturation\Money::fcfa(-$d->solde()) : $montants['solde'] }}</strong></dd></div>
                        @endif
                    </dl>
                </div>
                <p class="text-muted mt-2 mb-0">{{ $enLettresMaj }}</p>
                @if ($d->conditions)<h3 class="h6 mt-3">Conditions</h3><p style="white-space:pre-line">{{ $d->conditions }}</p>@endif
                @if ($d->notes)<h3 class="h6 mt-3">Notes</h3><p style="white-space:pre-line">{{ $d->notes }}</p>@endif
            </section>

            @if ($d->estFacture() && ! $d->estBrouillon())
                <section class="adm-card mb-30" aria-labelledby="paiements-titre">
                    <h2 class="adm-card__title" id="paiements-titre">Paiements</h2>
                    @if ($d->paiements->isEmpty())
                        <p class="text-muted mb-0">Aucun paiement enregistré.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table align-middle fact-table">
                                <caption class="adm-sr-only">Paiements reçus</caption>
                                <thead><tr><th scope="col">Date</th><th scope="col">Mode</th><th scope="col">Référence</th><th scope="col" class="fact-num">Montant</th><th scope="col"><span class="adm-sr-only">Actions</span></th></tr></thead>
                                <tbody>
                                    @foreach ($d->paiements as $p)
                                        <tr>
                                            <td>{{ $p->date_paiement->format('d/m/Y') }}</td>
                                            <td>{{ $p->libelleMode() }}</td>
                                            <td>{{ $p->reference ?: '—' }}@if ($p->notes)<div class="small text-muted">{{ $p->notes }}</div>@endif</td>
                                            <td class="fact-num">{{ \App\Support\Facturation\Money::fcfa($p->montant) }}</td>
                                            <td class="text-end">
                                                @can('deletePayment', $d)
                                                    <form method="post" action="{{ route('admin.facturation.paiements.destroy', [$d, $p]) }}" data-confirmer="Supprimer ce paiement de {{ \App\Support\Facturation\Money::fcfa($p->montant) }} ? Le solde et le statut seront recalculés." data-confirmer-bouton="Supprimer" data-danger>
                                                        @csrf @method('DELETE')<button type="submit" class="adm-iconbtn" aria-label="Supprimer le paiement du {{ $p->date_paiement->format('d/m/Y') }}"><i class="fas fa-trash-alt" aria-hidden="true"></i></button>
                                                    </form>
                                                @endcan
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @endif
        </div>

        <aside>
            <section class="adm-card mb-30" aria-labelledby="infos-titre">
                <h2 class="adm-card__title" id="infos-titre">Informations</h2>
                <dl class="fact-kv">
                    <dt>Numéro</dt><dd>{{ $d->numero ?? 'Attribué à l’émission' }}</dd>
                    <dt>Émission</dt><dd>{{ $d->date_emission?->format('d/m/Y') ?? '—' }}</dd>
                    @if ($d->estDevis())<dt>Validité</dt><dd>{{ $d->validite_jusqu_au?->format('d/m/Y') ?? 'À l’émission' }}</dd>@endif
                    @if ($d->estFacture())<dt>Échéance</dt><dd>{{ $d->date_echeance?->format('d/m/Y') ?? 'À l’émission' }}</dd>@endif
                    @if ($d->envoye_le)<dt>Envoyé le</dt><dd>{{ $d->envoye_le->format('d/m/Y H:i') }}</dd>@endif
                    @if ($d->consulte_le)<dt>Consulté par le client</dt><dd>{{ $d->consulte_le->format('d/m/Y H:i') }}</dd>@endif
                    @if ($d->accepte_le)<dt>Accepté le</dt><dd>{{ $d->accepte_le->format('d/m/Y H:i') }}@if ($d->accepte_nom) par {{ $d->accepte_nom }}@endif</dd>@endif
                    @if ($d->parent)<dt>Document d’origine</dt><dd><a href="{{ route('admin.facturation.documents.show', $d->parent) }}">{{ $d->parent->reference() }}</a></dd>@endif
                    @foreach ($d->enfants as $enfant)<dt>{{ $enfant->libelleType() }} lié</dt><dd><a href="{{ route('admin.facturation.documents.show', $enfant) }}">{{ $enfant->reference() }}</a></dd>@endforeach
                    @if ($d->commande)<dt>Commande</dt><dd>n° {{ $d->commande->Order_Number ?: $d->commande->id }}</dd>@endif
                    @if ($d->opportunite)<dt>Opportunité</dt><dd>{{ $d->opportunite->titre }}</dd>@endif
                    @if ($d->client)<dt>Fiche CRM</dt><dd>@can('crm-client-list')<a href="{{ route('admin.crm.clients.show', $d->client_id) }}">{{ $d->client->nom }}</a>@else{{ $d->client->nom }}@endcan</dd>@endif
                </dl>
            </section>

            @if ($lien)
                <section class="adm-card mb-30" aria-labelledby="lien-titre">
                    <h2 class="adm-card__title" id="lien-titre">Lien client</h2>
                    <p class="text-muted small">Signé et valable {{ $lienJours }} jours : le client consulte, télécharge{{ $d->estDevis() ? ' et accepte' : '' }} sans compte.</p>
                    <div class="fact-lien">
                        <label class="adm-sr-only" for="lien-client">Lien client</label>
                        <input id="lien-client" readonly value="{{ $lien }}" onfocus="this.select()">
                        <button type="button" class="tf-btn btn-stroke btn-sm" data-copier="#lien-client">Copier</button>
                    </div>
                    <p class="mt-2 mb-0"><a href="{{ $lien }}" target="_blank" rel="noopener">Ouvrir la page client<span class="adm-sr-only"> (nouvel onglet)</span></a></p>
                </section>
            @endif

            <section class="adm-card mb-30" aria-labelledby="journal-titre">
                <h2 class="adm-card__title" id="journal-titre">Journal</h2>
                <ul class="fact-journal">
                    @forelse ($journal as $e)
                        <li><strong>{{ $e->libelleAction() }}</strong>@if ($e->details) : {{ $e->details }}@endif
                            <time datetime="{{ $e->created_at->toIso8601String() }}">{{ $e->created_at->format('d/m/Y H:i') }} · {{ $e->auteur?->name ?? $e->acteur ?? 'Système' }}</time></li>
                    @empty
                        <li class="text-muted">Aucune activité.</li>
                    @endforelse
                </ul>
            </section>
        </aside>
    </div>

    @can('pay', $d)
        @include('admin.pages.facturation._paiement_modal')
    @endcan
    @can('credit', $d)
        @include('admin.pages.facturation._avoir_modal')
    @endcan
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/facturation/facturation.js') }}"></script>
@endpush
