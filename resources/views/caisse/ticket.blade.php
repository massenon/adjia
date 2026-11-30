<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Ticket {{ $vente->reference() }}</title>
    <link rel="stylesheet" href="{{ asset('backend/css/caisse-ticket.css') }}">
    <style>@page { size: {{ $format }}mm auto; margin: 0; }</style>
</head>
<body class="tk-page">
@php
    $s = $societe;
    $d = $document;
@endphp
<div class="tk-actions">
    <button type="button" onclick="window.print()">Imprimer</button>
    <a href="{{ route('admin.caisse.ventes.show', $vente) }}">Retour à la vente</a>
</div>
<div class="tk tk--{{ $format }}" id="ticket">
    @if ($logoUrl)<img class="tk-logo" src="{{ $logoUrl }}" alt="">@endif
    <div class="tk-c">
        <div class="tk-nom">{{ $s['raison_sociale'] ?? '' }}</div>
        @if (! empty($s['adresse']))<div>{{ $s['adresse'] }}</div>@endif
        @if (! empty($s['telephone']))<div>Tél. {{ $s['telephone'] }}</div>@endif
        @if (! empty($s['ifu']))<div>IFU : {{ $s['ifu'] }}</div>@endif
        @if (! empty($s['rccm']))<div>RCCM : {{ $s['rccm'] }}</div>@endif
        @if ($entete !== '')<div class="tk-pre">{{ $entete }}</div>@endif
    </div>

    @if ($duplicata)<div class="tk-duplicata">DUPLICATA</div>@endif
    @if (! $d->mecef_code)<div class="tk-mention">Ticket de caisse — non fiscal</div>@endif

    <div class="tk-row"><span>Ticket</span><span>{{ $vente->ticket_numero }}</span></div>
    <div class="tk-row"><span>Pro forma</span><span>{{ $d->numero }}</span></div>
    <div class="tk-row"><span>Date</span><span>{{ $vente->vendu_le->format('d/m/Y H:i') }}</span></div>
    <div class="tk-row"><span>Caissier</span><span>{{ $vente->caissier?->name }}</span></div>
    @if ($vente->client_nom)<div class="tk-row"><span>Client</span><span>{{ $vente->client_nom }}</span></div>@endif
    <hr class="tk-sep">

    @foreach ($lignes as $l)
        <div class="tk-ligne">
            <div class="tk-des">{{ $l['designation'] }}</div>
            <div class="tk-det">
                <span>@unless ($l['est_remise']){{ $l['quantite'] }} x {{ $l['prix_unitaire'] }}@if ($l['remise']) (-{{ $l['remise'] }})@endif @endunless</span>
                <span>{{ $l['total'] }}</span>
            </div>
        </div>
    @endforeach
    <hr class="tk-sep">

    @if ($vente->remise_totale > 0)
        <div class="tk-row"><span>Sous-total</span><span>{{ $totaux['sous_total'] }}</span></div>
        <div class="tk-row"><span>Remises</span><span>-{{ $totaux['remise'] }}</span></div>
    @endif
    @if ($tvaActive)
        <div class="tk-row"><span>Total HT</span><span>{{ $totaux['ht'] }}</span></div>
        <div class="tk-row"><span>TVA</span><span>{{ $totaux['tva'] }}</span></div>
    @endif
    <div class="tk-row tk-total"><span>TOTAL</span><span>{{ $totaux['ttc'] }}</span></div>
    @unless ($tvaActive)<div class="tk-c">{{ $s['mention_sans_tva'] ?? 'TVA non applicable' }}</div>@endunless
    <hr class="tk-sep">

    @foreach ($paiements as $p)
        <div class="tk-row"><span>{{ $p['libelle'] }}</span><span>{{ $p['montant'] }}</span></div>
        @if ($p['reference'])<div>&nbsp;&nbsp;Réf. {{ $p['reference'] }}</div>@endif
    @endforeach
    @if ($vente->rendu > 0)
        <div class="tk-row"><span>Espèces reçues</span><span>{{ $totaux['recu'] }}</span></div>
        <div class="tk-row"><span>Rendu</span><span>{{ $totaux['rendu'] }}</span></div>
    @endif

    @if ($d->mecef_code || $d->mecef_nim || $d->mecef_numero)
        <hr class="tk-sep">
        @if ($d->mecef_numero)<div>N° facture normalisée : {{ $d->mecef_numero }}</div>@endif
        @if ($d->mecef_code)<div>Code MECeF/DGI : {{ $d->mecef_code }}</div>@endif
        @if ($d->mecef_nim)<div>NIM : {{ $d->mecef_nim }}</div>@endif
    @endif

    @if ($qr)<div class="tk-qr" data-qr="{{ $qr }}" role="img" aria-label="QR code vers votre facture pro forma en ligne"></div>@endif
    <hr class="tk-sep">
    <div class="tk-pied">
        @if ($remerciement !== ''){{ $remerciement }}<br>@endif
        @if ($pied !== '')<span class="tk-pre">{{ $pied }}</span>@endif
    </div>
</div>
@if ($qr)
    <script src="{{ asset('backend/js/caisse/vendor/qrcode.js') }}"></script>
    <script src="{{ asset('backend/js/caisse/ticket.js') }}"></script>
@endif
<script>
    (function () {
        if (window.TicketQr) { document.querySelectorAll('[data-qr]').forEach(window.TicketQr.render); }
        if (/[?&]auto=1/.test(location.search)) { window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 200); }); }
    })();
</script>
</body>
</html>
