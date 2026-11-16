<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport Z {{ $session->numero_z }}</title>
    <style>
        @page { margin: 32px 38px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; line-height: 1.45; color: #101010; margin: 0; }
        h1 { margin: 0; font-size: 22px; color: #2F3BA2; text-transform: uppercase; }
        h2 { margin: 16px 0 6px; font-size: 11px; text-transform: uppercase; letter-spacing: .5px; color: #2F3BA2; }
        table { border-collapse: collapse; width: 100%; }
        th { background: #2F3BA2; color: #fff; padding: 5px 6px; font-size: 8.5px; text-align: left; text-transform: uppercase; }
        td { padding: 5px 6px; border-bottom: 1px solid #E9E9E9; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .muted { color: #5B6066; }
        .cadre { margin-top: 10px; padding: 8px 10px; border: 1px solid #E9E9E9; background: #F7F7F7; }
        .gras td { font-weight: bold; }
    </style>
</head>
<body>
@php use App\Support\Facturation\Money; use App\Models\Facturation\Paiement; use App\Models\Caisse\Mouvement; $r = $rapport; @endphp
<h1>Rapport Z {{ $session->numero_z }}</h1>
<p class="muted">{{ $session->pointVente?->nom }} · caissier : {{ $session->caissier?->name }}<br>
Ouverte le {{ $session->ouverte_le->format('d/m/Y H:i') }} · clôturée le {{ $session->cloturee_le->format('d/m/Y H:i') }}</p>

<h2>Synthèse</h2>
<table role="presentation">
    <tr><td>Nombre de ventes</td><td class="num">{{ $r['ventes'] }}</td></tr>
    <tr><td>Total HT</td><td class="num">{{ Money::fcfa($r['total_ht']) }}</td></tr>
    <tr><td>TVA</td><td class="num">{{ Money::fcfa($r['total_tva']) }}</td></tr>
    <tr class="gras"><td>Total TTC</td><td class="num">{{ Money::fcfa($r['total_ttc']) }}</td></tr>
    <tr><td>Remises accordées</td><td class="num">{{ Money::fcfa($r['remises']) }}</td></tr>
    <tr><td>Retours ({{ $r['retours_nombre'] }})</td><td class="num">{{ Money::fcfa($r['retours_montant']) }}</td></tr>
</table>

<h2>Encaissements par mode</h2>
<table role="presentation">
    @forelse ($r['par_mode'] as $mode => $montant)<tr><td>{{ Paiement::MODES[$mode] ?? $mode }}</td><td class="num">{{ Money::fcfa($montant) }}</td></tr>@empty<tr><td>Aucun encaissement</td><td></td></tr>@endforelse
</table>

<h2>Espèces dans le tiroir</h2>
<table role="presentation">
    <tr><td>Fond de caisse</td><td class="num">{{ Money::fcfa($r['fond_caisse']) }}</td></tr>
    <tr><td>+ Espèces encaissées</td><td class="num">{{ Money::fcfa($r['especes_encaissees']) }}</td></tr>
    <tr><td>+ Dépôts</td><td class="num">{{ Money::fcfa($r['depots']) }}</td></tr>
    <tr><td>- Retraits</td><td class="num">{{ Money::fcfa($r['retraits']) }}</td></tr>
    <tr><td>- Dépenses</td><td class="num">{{ Money::fcfa($r['depenses']) }}</td></tr>
    <tr><td>- Retours remboursés en espèces</td><td class="num">{{ Money::fcfa($r['retours_especes']) }}</td></tr>
    <tr class="gras"><td>Espèces attendues</td><td class="num">{{ Money::fcfa($session->especes_theoriques) }}</td></tr>
    <tr class="gras"><td>Espèces comptées</td><td class="num">{{ Money::fcfa($session->especes_comptees) }}</td></tr>
    <tr class="gras"><td>Écart</td><td class="num">{{ Money::fcfa($session->ecart) }}</td></tr>
</table>
@if ($session->note_cloture)<div class="cadre">Note de clôture : {{ $session->note_cloture }}</div>@endif

<h2>Ventes</h2>
<table>
    <thead><tr><th>Ticket</th><th>Heure</th><th class="num">Total TTC</th></tr></thead>
    <tbody>@foreach ($ventes as $v)<tr><td>{{ $v->reference() }}</td><td>{{ $v->vendu_le->format('H:i') }}</td><td class="num">{{ Money::fcfa($v->total_ttc) }}</td></tr>@endforeach</tbody>
</table>

@if ($session->mouvements->isNotEmpty())
    <h2>Mouvements de caisse</h2>
    <table>
        <thead><tr><th>Type</th><th>Motif</th><th>Justificatif</th><th class="num">Montant</th></tr></thead>
        <tbody>@foreach ($session->mouvements as $m)<tr><td>{{ $m->libelleType() }}</td><td>{{ $m->motif }}</td><td>{{ $m->justificatif }}</td><td class="num">{{ Mouvement::TYPES[$m->type][1] > 0 ? '+' : '-' }}{{ Money::fcfa($m->montant) }}</td></tr>@endforeach</tbody>
    </table>
@endif
<p class="muted" style="margin-top:14px;">Rapport figé à la clôture. Document interne non fiscal.</p>
</body>
</html>
