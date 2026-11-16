@php
    use App\Support\Facturation\Money;
    $colonnes = $t['colonnes'];
    $nombre = fn ($v) => $v === null || $v === '' ? '' : Money::nombre($v);
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $t['titre'] }}</title>
    <style>
        @page { size: A4 landscape; margin: 34px 30px 56px 30px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 8.5px; color: #101010; }
        h1 { font-size: 15px; margin: 0 0 3px; color: #986848; }
        .sous { color: #5B6066; margin: 0 0 6px; font-size: 9.5px; }
        .mention { border: 1px solid #B45309; background: #FEF3C7; color: #7C2D12; padding: 5px 8px; margin: 0 0 8px; font-size: 8.5px; font-weight: bold; }
        .resume { margin: 0 0 8px; border-collapse: collapse; }
        .resume td { padding: 2px 10px 2px 0; }
        table.etat { width: 100%; border-collapse: collapse; }
        table.etat th { background: #986848; color: #fff; padding: 4px 5px; text-align: left; font-size: 8.5px; }
        table.etat td { padding: 3px 5px; border-bottom: 1px solid #E9E9E9; vertical-align: top; }
        table.etat thead { display: table-header-group; }
        table.etat tr { page-break-inside: avoid; }
        .num { text-align: right; white-space: nowrap; }
        .titre td { background: #F1F2FA; font-weight: bold; }
        .total td { font-weight: bold; border-top: 1px solid #101010; background: #F7F7F7; }
        .pied { position: fixed; bottom: -36px; left: 0; right: 0; font-size: 7.5px; color: #5B6066; border-top: 1px solid #E9E9E9; padding-top: 4px; }
        .pied .page:after { content: counter(page) " / " counter(pages); }
    </style>
</head>
<body>
    <h1>{{ $t['titre'] }}</h1>
    <p class="sous">{{ $societe }} · {{ $t['sous_titre'] }}</p>
    <p class="mention">{{ $t['mention'] }}</p>
    @if ($t['resume'])
        <table class="resume">
            @foreach ($t['resume'] as [$libelle, $montant])
                <tr><td>{{ $libelle }}</td>@if ($montant !== null)<td class="num"><strong>{{ Money::fcfa($montant) }}</strong></td>@endif</tr>
            @endforeach
        </table>
    @endif
    <table class="etat">
        <thead>
            <tr>@foreach ($colonnes as $c)<th class="{{ $c['type'] === 'montant' ? 'num' : '' }}">{{ $c['libelle'] }}</th>@endforeach</tr>
        </thead>
        <tbody>
            @forelse ($t['lignes'] as $l)
                <tr class="{{ $l['_style'] ?? 'normal' }}">
                    @foreach ($colonnes as $c)
                        @php $v = $l[$c['cle']] ?? null; @endphp
                        <td class="{{ $c['type'] === 'montant' ? 'num' : '' }}">
                            @if ($c['type'] === 'montant'){{ $nombre($v) }}@elseif ($c['type'] === 'date' && $v){{ \Carbon\Carbon::parse($v)->format('d/m/Y') }}@else{{ $v }}@endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($colonnes) }}">{{ $t['vide'] ?? 'Aucune donnée sur la période.' }}</td></tr>
            @endforelse
            @if ($t['totaux'] !== null)
                <tr class="total">
                    @foreach ($colonnes as $i => $c)
                        <td class="{{ $c['type'] === 'montant' ? 'num' : '' }}">@if ($i === 0) TOTAL @elseif (isset($t['totaux'][$c['cle']])) {{ $nombre($t['totaux'][$c['cle']]) }} @endif</td>
                    @endforeach
                </tr>
            @endif
        </tbody>
    </table>
    <div class="pied">
        État préliminaire généré le {{ $genere->format('d/m/Y à H:i') }} · montants en FCFA · à valider par un expert-comptable · Page <span class="page"></span>
    </div>
</body>
</html>
