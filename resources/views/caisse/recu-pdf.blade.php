<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Reçu {{ $vente->reference() }}</title>
    <style>
        @page { margin: 30px 34px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; line-height: 1.45; color: #101010; margin: 0; }
        h1, p { margin: 0; }
        table { border-collapse: collapse; width: 100%; }
        .primary { color: #986848; }
        .muted { color: #5B6066; }
        .logo { max-height: 44px; max-width: 160px; }
        .titre { text-align: right; }
        .titre h1 { font-size: 20px; text-transform: uppercase; letter-spacing: 1px; color: #986848; }
        .bandeau { height: 3px; background: #986848; margin: 10px 0 12px; }
        .lignes th { background: #986848; color: #fff; padding: 5px 6px; font-size: 8.5px; text-align: left; text-transform: uppercase; }
        .lignes td { padding: 5px 6px; border-bottom: 1px solid #E9E9E9; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .totaux td { padding: 3px 6px; }
        .totaux .ttc td { background: #986848; color: #fff; font-weight: bold; font-size: 11px; padding: 6px; }
        .mention { margin-bottom: 10px; padding: 6px 9px; border: 1.5px solid #986848; color: #5B3F2A; font-size: 8.5px; font-weight: bold; }
        .note { margin-top: 12px; padding: 6px 9px; border: 1px solid #E9E9E9; background: #F7F7F7; font-size: 8.5px; }
    </style>
</head>
<body>
@php $s = $societe; $d = $document; @endphp
<table role="presentation">
    <tr>
        <td style="width:55%; vertical-align: top;">
            @if ($logo)<img class="logo" src="{{ $logo }}" alt=""><br>@endif
            <strong class="primary" style="font-size: 13px;">{{ $s['raison_sociale'] ?? '' }}</strong><br>
            @if (! empty($s['adresse'])){{ $s['adresse'] }}<br>@endif
            @if (! empty($s['telephone']))Tél. : {{ $s['telephone'] }}<br>@endif
            @if (! empty($s['ifu']))IFU : {{ $s['ifu'] }}@endif @if (! empty($s['rccm'])) · RCCM : {{ $s['rccm'] }}@endif
        </td>
        <td class="titre" style="vertical-align: top;">
            <h1>Reçu</h1>
            <p><strong>{{ $vente->reference() }}</strong></p>
            <p class="muted">Facture pro forma {{ $d->numero }}<br>{{ $vente->vendu_le->format('d/m/Y H:i') }}<br>{{ $vente->pointVente?->nom }}</p>
        </td>
    </tr>
</table>
<div class="bandeau"></div>
<p class="mention">{{ $mention }} Acquittée : reçu de paiement, sans valeur fiscale.</p>
@if ($vente->client_nom)<p style="margin-bottom: 8px;">Client : <strong>{{ $vente->client_nom }}</strong></p>@endif

<table class="lignes" role="presentation">
    <thead><tr><th>Désignation</th><th class="num">Qté</th><th class="num">Prix unitaire</th><th class="num">Total HT</th></tr></thead>
    <tbody>
    @foreach ($lignes as $l)
        <tr>
            <td>{{ $l['designation'] }}@if ($l['remise']) <span class="muted">(remise {{ $l['remise'] }})</span>@endif</td>
            <td class="num">{{ $l['est_remise'] ? '' : $l['quantite'] }}</td>
            <td class="num">{{ $l['est_remise'] ? '' : $l['prix_unitaire'] }}</td>
            <td class="num">{{ $l['total'] }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<table class="totaux" role="presentation" style="margin-top: 8px; width: 55%; margin-left: 45%;">
    @if ($tvaActive)
        <tr><td>Total HT</td><td class="num">{{ $totaux['ht'] }}</td></tr>
        <tr><td>TVA</td><td class="num">{{ $totaux['tva'] }}</td></tr>
    @endif
    <tr class="ttc"><td>Total payé</td><td class="num">{{ $totaux['ttc'] }}</td></tr>
    @foreach ($paiements as $p)
        <tr><td>{{ $p['libelle'] }}@if ($p['reference']) <span class="muted">({{ $p['reference'] }})</span>@endif</td><td class="num">{{ $p['montant'] }}</td></tr>
    @endforeach
    @if ($vente->rendu > 0)<tr><td>Rendu</td><td class="num">{{ $totaux['rendu'] }}</td></tr>@endif
</table>

<div class="note">
    @unless ($d->mecef_code)Reçu de caisse — document non fiscal. La facture pro forma complète est disponible auprès de {{ $s['raison_sociale'] ?? 'nous' }}.@else Facture normalisée : code MECeF/DGI {{ $d->mecef_code }} @if ($d->mecef_nim) · NIM {{ $d->mecef_nim }}@endif @endunless
    @if ($remerciement !== '')<br>{{ $remerciement }}@endif
</div>
</body>
</html>
