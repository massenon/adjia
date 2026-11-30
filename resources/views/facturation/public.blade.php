<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>{{ $document->libelleType() }} {{ $document->numero }} | {{ $societe['raison_sociale'] ?? config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('frontend/amerce/fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/facturation-client.css') }}">
</head>
<body class="fc">
@php $d = $document; $s = $societe; @endphp
    <a class="fc-skip" href="#document">Aller au document</a>
    <div class="fc-wrap">
        <header class="fc-head">
            @if ($logo)<img src="{{ $logo }}" alt="{{ $s['raison_sociale'] ?? '' }}">@else<span class="fc-marque">{{ $s['raison_sociale'] ?? '' }}</span>@endif
            <span class="fc-pied">Lien valable jusqu’au {{ $expireLe->format('d/m/Y') }}</span>
        </header>

        <main id="document" tabindex="-1">
            @if (session('success'))<p class="fc-alerte ok" role="status">{{ session('success') }}</p>@endif
            @if (session('error'))<p class="fc-alerte ko" role="alert">{{ session('error') }}</p>@endif

            <section class="fc-card" aria-labelledby="titre">
                <div class="fc-titre">
                    <h1 id="titre">{{ $d->libelleType() }} {{ $d->numero }}</h1>
                    <span class="fc-badge {{ in_array($d->statut, ['accepte', 'payee'], true) ? 'ok' : (in_array($d->statut, ['refuse', 'expire', 'annulee'], true) ? 'ko' : '') }}">{{ $d->libelleStatut() }}</span>
                </div>
                @if ($mention)<p class="fc-alerte note" role="note">{{ $mention }}</p>@endif
                @if ($acquittee)<p class="fc-alerte ok" role="status"><strong>Acquittée</strong> : reçu de paiement, sans valeur fiscale.</p>@endif
                @if ($d->objet)<p><strong>Objet :</strong> {{ $d->objet }}</p>@endif

                <div class="fc-cols">
                    <div>
                        <h2>Émetteur</h2>
                        <strong>{{ $s['raison_sociale'] ?? '' }}</strong><br>
                        @if (! empty($s['adresse'])){{ $s['adresse'] }}<br>@endif
                        @if (! empty($s['telephone'])){{ $s['telephone'] }}<br>@endif
                        @if (! empty($s['email'])){{ $s['email'] }}<br>@endif
                        @if (! empty($s['ifu']))IFU : {{ $s['ifu'] }}@endif
                    </div>
                    <div>
                        <h2>Destinataire</h2>
                        <strong>{{ $d->client_nom }}</strong><br>
                        @if ($d->client_entreprise){{ $d->client_entreprise }}<br>@endif
                        @if ($d->client_adresse){{ $d->client_adresse }}@endif
                    </div>
                </div>

                <p>
                    Émis le {{ $d->date_emission?->format('d/m/Y') }}
                    @if ($d->estDevis() && $d->validite_jusqu_au) · valable jusqu’au {{ $d->validite_jusqu_au->format('d/m/Y') }}@endif
                    @if ($d->estFacture() && $d->date_echeance) · à régler avant le {{ $d->date_echeance->format('d/m/Y') }}@endif
                </p>

                <div class="fc-table-wrap">
                    <table>
                        <caption class="fc-desc" style="text-align:left;padding-bottom:6px">Détail des lignes (montants en FCFA)</caption>
                        <thead><tr><th scope="col">Désignation</th><th scope="col" class="num">Qté</th><th scope="col" class="num">Prix HT</th>@if ($avecRemise)<th scope="col" class="num">Remise</th>@endif @if ($d->tva_active)<th scope="col" class="num">TVA</th>@endif<th scope="col" class="num">Total HT</th></tr></thead>
                        <tbody>
                            @foreach ($lignes as $l)
                                <tr>
                                    <td>{{ $l['designation'] }}@if ($l['description'])<div class="fc-desc">{!! nl2br(e($l['description'])) !!}</div>@endif</td>
                                    <td class="num">{{ $l['quantite'] }} {{ $l['unite'] }}</td>
                                    <td class="num">{{ $l['prix_unitaire'] }}</td>
                                    @if ($avecRemise)<td class="num">{{ $l['remise'] }}</td>@endif
                                    @if ($d->tva_active)<td class="num">{{ $l['tva'] }}</td>@endif
                                    <td class="num">{{ $l['total_ht'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="fc-totaux">
                    <div><span>Total HT</span><span>{{ $montants['total_ht'] }}</span></div>
                    @if ($d->tva_active)@foreach ($tva as $t)<div><span>TVA {{ $t['taux'] }}</span><span>{{ $t['montant'] }}</span></div>@endforeach @endif
                    <div class="ttc"><span>{{ $d->tva_active ? 'Total TTC' : 'Total à payer' }}</span><span>{{ $montants['total_ttc'] }}</span></div>
                    @if ($d->estFacture())
                        @if ($d->montant_paye > 0)<div><span>Déjà réglé</span><span>- {{ $montants['paye'] }}</span></div>@endif
                        <div><strong>Reste à payer</strong><strong>{{ $montants['solde'] }}</strong></div>
                    @endif
                </div>
                <p class="fc-lettres">Arrêté à la somme de <strong>{{ $enLettres }}</strong>.</p>

                @if ($d->conditions)<h2 style="margin-top:20px">Conditions</h2><p class="fc-pre">{{ $d->conditions }}</p>@endif
                @if ($d->estFacture() && (! empty($s['coordonnees_bancaires']) || ! empty($s['mobile_money'])))
                    <h2 style="margin-top:20px">Comment payer</h2>
                    @if (! empty($s['coordonnees_bancaires']))<p class="fc-pre">{{ $s['coordonnees_bancaires'] }}</p>@endif
                    @if (! empty($s['mobile_money']))<p class="fc-pre">{{ $s['mobile_money'] }}</p>@endif
                @endif

                <div class="fc-actions">
                    <a class="fc-btn {{ $accepterUrl ? 'sec' : '' }}" href="{{ $pdfUrl }}">Télécharger le PDF</a>
                </div>
            </section>

            @if ($accepterUrl)
                <section class="fc-card fc-accord" aria-labelledby="accord-titre">
                    <h2 id="accord-titre" style="font-size:20px;text-transform:none;letter-spacing:0;color:var(--fc-text)">Accepter ce devis</h2>
                    <p>En acceptant, vous confirmez votre accord sur le contenu et le montant de ce devis. Nous vous recontactons ensuite pour la suite.</p>
                    <form method="post" action="{{ $accepterUrl }}" novalidate>
                        @csrf
                        <div class="fc-champ">
                            <label for="nom">Votre nom complet</label>
                            <input type="text" id="nom" name="nom" value="{{ old('nom') }}" autocomplete="name" required @error('nom') aria-invalid="true" aria-describedby="nom-e" @enderror>
                            @error('nom')<span class="fc-erreur" id="nom-e">{{ $message }}</span>@enderror
                        </div>
                        <div class="fc-champ">
                            <label><input type="checkbox" name="accord" value="1" required @error('accord') aria-invalid="true" aria-describedby="accord-e" @enderror> J’accepte ce devis de {{ $montants['total_ttc'] }}.</label>
                            @error('accord')<span class="fc-erreur" id="accord-e">{{ $message }}</span>@enderror
                        </div>
                        <button class="fc-btn" type="submit">Accepter le devis</button>
                    </form>
                </section>
            @elseif ($d->estDevis() && $d->statut === 'accepte')
                <p class="fc-alerte ok" role="status">Devis accepté le {{ $d->accepte_le?->format('d/m/Y') }}@if ($d->accepte_nom) par {{ $d->accepte_nom }}@endif. Merci pour votre confiance.</p>
            @elseif ($d->estDevis() && in_array($d->statut, ['expire', 'refuse'], true))
                <p class="fc-alerte ko" role="status">Ce devis n’est plus valable. Contactez-nous pour en obtenir un nouveau.</p>
            @endif
        </main>

        <footer class="fc-pied">
            {{ $s['raison_sociale'] ?? '' }}@if (! empty($s['telephone'])) · {{ $s['telephone'] }}@endif @if (! empty($s['email'])) · {{ $s['email'] }}@endif
        </footer>
    </div>
</body>
</html>
