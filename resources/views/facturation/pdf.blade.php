<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>{{ $document->libelleType() }} {{ $document->reference() }}</title>
    <style>
        @page { margin: 34px 38px 62px 38px; }
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5px; line-height: 1.45; color: #101010; margin: 0; }
        h1, h2, h3, p { margin: 0; }
        .primary { color: #986848; }
        .muted { color: #5B6066; }
        table { border-collapse: collapse; width: 100%; }
        .head td { vertical-align: top; }
        .logo { max-height: 56px; max-width: 190px; }
        .brand-name { font-size: 15px; font-weight: bold; color: #986848; }
        .titre { text-align: right; }
        .titre h1 { font-size: 19px; letter-spacing: 1px; text-transform: uppercase; color: #986848; }
        .titre .numero { font-size: 12px; font-weight: bold; margin-top: 2px; }
        .badge { display: inline-block; margin-top: 6px; padding: 2px 9px; border: 1px solid #986848; color: #986848; font-size: 8.5px; font-weight: bold; text-transform: uppercase; }
        .bandeau { height: 4px; background: #986848; margin: 14px 0 16px; }
        .parties td { width: 50%; vertical-align: top; padding-right: 14px; }
        .parties h2 { font-size: 8.5px; text-transform: uppercase; letter-spacing: .6px; color: #5B6066; margin-bottom: 4px; }
        .parties strong { font-size: 11px; }
        .meta { margin: 14px 0 12px; border: 1px solid #E9E9E9; background: #F7F7F7; }
        .meta td { padding: 6px 10px; vertical-align: top; }
        .meta .label { display: block; font-size: 8px; text-transform: uppercase; letter-spacing: .5px; color: #5B6066; }
        .objet { margin: 0 0 8px; font-size: 10.5px; }
        .lignes th { background: #986848; color: #FFFFFF; padding: 6px 7px; font-size: 8.5px; text-align: left; text-transform: uppercase; letter-spacing: .3px; }
        .lignes td { padding: 6px 7px; border-bottom: 1px solid #E9E9E9; vertical-align: top; }
        .lignes tr { page-break-inside: avoid; }
        .lignes .num { text-align: right; white-space: nowrap; }
        .lignes .desc { color: #5B6066; font-size: 8.5px; margin-top: 2px; }
        .bas { margin-top: 14px; page-break-inside: avoid; }
        .bas td { vertical-align: top; }
        .totaux { width: 100%; }
        .totaux td { padding: 4px 8px; }
        .totaux .num { text-align: right; white-space: nowrap; }
        .totaux .ttc td { background: #986848; color: #FFFFFF; font-size: 11px; font-weight: bold; padding: 7px 8px; }
        .totaux .reste td { font-weight: bold; border-top: 1px solid #101010; }
        .lettres { margin-top: 10px; padding: 7px 10px; border-left: 3px solid #986848; background: #F7F7F7; }
        .bloc { margin-top: 12px; page-break-inside: avoid; }
        .bloc h3 { font-size: 8.5px; text-transform: uppercase; letter-spacing: .6px; color: #986848; margin-bottom: 3px; }
        .bloc p { white-space: pre-line; }
        .mention { margin: 0 0 12px; padding: 7px 10px; border: 1.5px solid #986848; color: #5B3F2A; font-size: 9px; font-weight: bold; }
        .acquittee { display: inline-block; margin-top: 6px; padding: 3px 12px; border: 2px solid #2E7D32; color: #2E7D32; font-size: 13px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; }
        .mecef { margin-top: 12px; padding: 6px 10px; border: 1px solid #E9E9E9; font-size: 8.5px; }
        .pied { position: fixed; left: 0; right: 0; bottom: -42px; font-size: 8px; color: #5B6066; border-top: 1px solid #E9E9E9; padding-top: 5px; }
        .pied .page:after { content: counter(page) " / " counter(pages); }
    </style>
</head>
<body>
    @php
        $d = $document;
        $s = $societe;
    @endphp

    <table class="head" role="presentation">
        <tr>
            <td style="width:55%">
                @if ($logo)<img class="logo" src="{{ $logo }}" alt="{{ $s['raison_sociale'] ?? '' }}"><br>@endif
                <span class="brand-name">{{ $s['raison_sociale'] ?? '' }}</span>
            </td>
            <td class="titre">
                <h1>{{ $d->libelleType() }}</h1>
                <p class="numero">{{ $d->numero ?? 'Brouillon' }}</p>
                <span class="badge">{{ $d->libelleStatut() }}</span>
                @if ($acquittee)<br><span class="acquittee">Acquittée</span>@endif
            </td>
        </tr>
    </table>
    <div class="bandeau"></div>
    @if ($mention)<p class="mention">{{ $mention }}</p>@endif

    <table class="parties" role="presentation">
        <tr>
            <td>
                <h2>Émetteur</h2>
                <strong>{{ $s['raison_sociale'] ?? '' }}</strong><br>
                @if (! empty($s['adresse'])){{ $s['adresse'] }}<br>@endif
                @if (! empty($s['telephone']))Tél. : {{ $s['telephone'] }}<br>@endif
                @if (! empty($s['email'])){{ $s['email'] }}<br>@endif
                @if (! empty($s['ifu']))IFU : {{ $s['ifu'] }}<br>@endif
                @if (! empty($s['rccm']))RCCM : {{ $s['rccm'] }}@endif
            </td>
            <td>
                <h2>{{ $d->estDevis() ? 'Destinataire du devis' : ($d->estAvoir() ? 'Client crédité' : 'Client') }}</h2>
                <strong>{{ $d->client_nom }}</strong><br>
                @if ($d->client_entreprise){{ $d->client_entreprise }}<br>@endif
                @if ($d->client_adresse){{ $d->client_adresse }}<br>@endif
                @if ($d->client_telephone)Tél. : {{ $d->client_telephone }}<br>@endif
                @if ($d->client_email){{ $d->client_email }}<br>@endif
                @if ($d->client_ifu)IFU : {{ $d->client_ifu }}@endif
            </td>
        </tr>
    </table>

    <table class="meta" role="presentation">
        <tr>
            <td><span class="label">Date d’émission</span>{{ $d->date_emission?->format('d/m/Y') ?? 'à l’émission' }}</td>
            @if ($d->estDevis())
                <td><span class="label">Valable jusqu’au</span>{{ $d->validite_jusqu_au?->format('d/m/Y') ?? 'à l’émission' }}</td>
            @elseif ($d->estFacture())
                <td><span class="label">Échéance</span>{{ $d->date_echeance?->format('d/m/Y') ?? 'à l’émission' }}</td>
            @else
                <td><span class="label">Facture pro forma d’origine</span>{{ $d->parent?->numero ?? '—' }}</td>
            @endif
            @if ($d->estFacture() && $d->parent)
                <td><span class="label">Devis d’origine</span>{{ $d->parent->numero }}</td>
            @endif
            <td><span class="label">Devise</span>Franc CFA (XOF)</td>
        </tr>
    </table>

    @if ($d->objet)<p class="objet"><strong>Objet :</strong> {{ $d->objet }}</p>@endif
    @if ($d->estAvoir() && $d->motif)<p class="objet"><strong>Motif :</strong> {{ $d->motif }}</p>@endif

    <table class="lignes">
        <thead>
            <tr>
                <th>Désignation</th>
                <th class="num">Qté</th>
                <th class="num">Prix unitaire HT</th>
                @if ($avecRemise)<th class="num">Remise</th>@endif
                @if ($d->tva_active)<th class="num">TVA</th>@endif
                <th class="num">Total HT</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($lignes as $l)
                <tr>
                    <td>{{ $l['designation'] }}@if ($l['description'])<div class="desc">{!! nl2br(e($l['description'])) !!}</div>@endif</td>
                    <td class="num">{{ $l['quantite'] }} {{ $l['unite'] }}</td>
                    <td class="num">{{ $l['prix_unitaire'] }}</td>
                    @if ($avecRemise)<td class="num">{{ $l['remise'] }}</td>@endif
                    @if ($d->tva_active)<td class="num">{{ $l['tva'] }}</td>@endif
                    <td class="num">{{ $l['total_ht'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="bas" role="presentation">
        <tr>
            <td style="width:46%; padding-right: 16px;">
                <div class="lettres">
                    <span class="muted">{{ $d->estAvoir() ? 'Arrêté le présent avoir à la somme de' : 'Arrêté le présent document à la somme de' }}</span><br>
                    <strong>{{ $enLettresMaj }}</strong>
                </div>
            </td>
            <td>
                <table class="totaux">
                    @if ($avecRemise)
                        <tr><td>Sous-total avant remises</td><td class="num">{{ $montants['sous_total_brut'] }}</td></tr>
                        <tr><td>Remises</td><td class="num">- {{ $montants['remise_total'] }}</td></tr>
                    @endif
                    <tr><td>Total HT</td><td class="num">{{ $montants['total_ht'] }}</td></tr>
                    @if ($d->tva_active)
                        @foreach ($tva as $t)
                            <tr><td>TVA {{ $t['taux'] }}</td><td class="num">{{ $t['montant'] }}</td></tr>
                        @endforeach
                    @endif
                    <tr class="ttc"><td>{{ $d->tva_active ? 'Total TTC' : 'Total à payer' }}</td><td class="num">{{ $montants['total_ttc'] }}</td></tr>
                    @if ($d->estFacture() && ! $d->estBrouillon())
                        @if ($d->montant_avoirs > 0)<tr><td>Avoirs sur pro forma</td><td class="num">- {{ $montants['avoirs'] }}</td></tr>@endif
                        @if ($d->montant_paye > 0)<tr><td>Déjà réglé</td><td class="num">- {{ $montants['paye'] }}</td></tr>@endif
                        <tr class="reste"><td>Reste à payer</td><td class="num">{{ $montants['solde'] }}</td></tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>

    @if (! $d->tva_active && ! empty($s['mention_sans_tva']))
        <div class="bloc"><p>{{ $s['mention_sans_tva'] }}</p></div>
    @endif
    @if ($d->conditions)
        <div class="bloc"><h3>{{ $d->estDevis() ? 'Conditions du devis' : 'Conditions de paiement' }}</h3><p>{{ $d->conditions }}</p></div>
    @endif
    @if ($d->estFacture() || $d->estDevis())
        @if (! empty($s['coordonnees_bancaires']) || ! empty($s['mobile_money']))
            <div class="bloc">
                <h3>Coordonnées de paiement</h3>
                @if (! empty($s['coordonnees_bancaires']))<p>{{ $s['coordonnees_bancaires'] }}</p>@endif
                @if (! empty($s['mobile_money']))<p>{{ $s['mobile_money'] }}</p>@endif
            </div>
        @endif
    @endif
    @if ($d->notes)
        <div class="bloc"><h3>Notes</h3><p>{{ $d->notes }}</p></div>
    @endif
    @if ($d->mecef_numero || $d->mecef_code || $d->mecef_nim)
        <div class="mecef">
            <strong>Identifiants de facturation normalisée</strong>
            @if ($d->mecef_numero) · N° {{ $d->mecef_numero }}@endif
            @if ($d->mecef_code) · Code MECeF : {{ $d->mecef_code }}@endif
            @if ($d->mecef_nim) · NIM : {{ $d->mecef_nim }}@endif
        </div>
    @endif
    @if ($d->estDevis() && $d->accepte_le)
        <div class="bloc"><h3>Bon pour accord</h3><p>Accepté le {{ $d->accepte_le->format('d/m/Y') }}@if ($d->accepte_nom) par {{ $d->accepte_nom }}@endif.</p></div>
    @endif

    <div class="pied">
        {{ $s['raison_sociale'] ?? '' }}@if (! empty($s['ifu'])) · IFU {{ $s['ifu'] }}@endif @if (! empty($s['rccm'])) · RCCM {{ $s['rccm'] }}@endif
        @if (! empty($s['mentions_legales']))<br>{{ \Illuminate\Support\Str::limit(str_replace("\n", ' ', $s['mentions_legales']), 260) }}@endif
        <br>{{ $d->libelleType() }} {{ $d->numero ?? '(brouillon)' }} · Page <span class="page"></span>
    </div>
</body>
</html>
