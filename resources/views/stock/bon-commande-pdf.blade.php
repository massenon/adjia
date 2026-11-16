<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bon de commande {{ $bon->reference() }}</title>
    <style>
        @page { margin: 34px 38px 62px 38px; }
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5px; line-height: 1.45; color: #101010; margin: 0; }
        h1, h2, p { margin: 0; }
        table { border-collapse: collapse; width: 100%; }
        .head td { vertical-align: top; }
        .logo { max-height: 56px; max-width: 190px; }
        .brand-name { font-size: 15px; font-weight: bold; color: #2F3BA2; }
        .titre { text-align: right; }
        .titre h1 { font-size: 22px; letter-spacing: 1px; text-transform: uppercase; color: #2F3BA2; }
        .titre .numero { font-size: 12px; font-weight: bold; margin-top: 2px; }
        .bandeau { height: 4px; background: #2F3BA2; margin: 14px 0 16px; }
        .parties td { width: 50%; vertical-align: top; padding-right: 14px; }
        .parties h2 { font-size: 8.5px; text-transform: uppercase; letter-spacing: .6px; color: #5B6066; margin-bottom: 4px; }
        .meta { margin: 14px 0 12px; border: 1px solid #E9E9E9; background: #F7F7F7; }
        .meta td { padding: 6px 10px; vertical-align: top; }
        .meta .label { display: block; font-size: 8px; text-transform: uppercase; color: #5B6066; }
        .lignes th { background: #2F3BA2; color: #FFFFFF; padding: 6px 7px; font-size: 8.5px; text-align: left; text-transform: uppercase; }
        .lignes td { padding: 6px 7px; border-bottom: 1px solid #E9E9E9; vertical-align: top; }
        .lignes tr { page-break-inside: avoid; }
        .num { text-align: right; white-space: nowrap; }
        .total td { padding: 7px 8px; background: #2F3BA2; color: #FFFFFF; font-weight: bold; font-size: 11px; }
        .bloc { margin-top: 12px; page-break-inside: avoid; }
        .bloc h2 { font-size: 8.5px; text-transform: uppercase; color: #2F3BA2; margin-bottom: 3px; }
        .bloc p { white-space: pre-line; }
        .pied { position: fixed; left: 0; right: 0; bottom: -42px; font-size: 8px; color: #5B6066; border-top: 1px solid #E9E9E9; padding-top: 5px; }
        .pied .page:after { content: counter(page) " / " counter(pages); }
    </style>
</head>
<body>
    @php $f = $bon->fournisseur; @endphp
    <table class="head" role="presentation">
        <tr>
            <td style="width:55%">
                @if ($logo)<img class="logo" src="{{ $logo }}" alt="{{ $societe['raison_sociale'] ?? '' }}"><br>@endif
                <span class="brand-name">{{ $societe['raison_sociale'] ?? '' }}</span>
            </td>
            <td class="titre">
                <h1>Bon de commande</h1>
                <p class="numero">{{ $bon->numero ?? 'Brouillon' }}</p>
            </td>
        </tr>
    </table>
    <div class="bandeau"></div>

    <table class="parties" role="presentation">
        <tr>
            <td>
                <h2>Acheteur</h2>
                <strong>{{ $societe['raison_sociale'] ?? '' }}</strong><br>
                @if (! empty($societe['adresse'])){{ $societe['adresse'] }}<br>@endif
                @if (! empty($societe['telephone']))Tél. : {{ $societe['telephone'] }}<br>@endif
                @if (! empty($societe['email'])){{ $societe['email'] }}<br>@endif
                @if (! empty($societe['ifu']))IFU : {{ $societe['ifu'] }}@endif
            </td>
            <td>
                <h2>Fournisseur</h2>
                <strong>{{ $f->raison_sociale }}</strong><br>
                @if ($f->contact)À l’attention de {{ $f->contact }}<br>@endif
                @if ($f->adresse){{ $f->adresse }}<br>@endif
                @if ($f->ville || $f->pays){{ trim($f->ville . ', ' . $f->pays, ', ') }}<br>@endif
                @if ($f->telephone)Tél. : {{ $f->telephone }}<br>@endif
                @if ($f->email){{ $f->email }}@endif
            </td>
        </tr>
    </table>

    <table class="meta" role="presentation">
        <tr>
            <td><span class="label">Date d’émission</span>{{ $bon->date_emission?->format('d/m/Y') ?? '—' }}</td>
            <td><span class="label">Livraison souhaitée</span>{{ $bon->date_livraison_prevue?->format('d/m/Y') ?? 'Dès que possible' }}</td>
            <td><span class="label">Livrer à</span>{{ $bon->emplacement?->nom ?? 'Atelier' }}</td>
            <td><span class="label">Paiement</span>{{ $f->conditions_paiement ?: 'À convenir' }}</td>
        </tr>
    </table>

    <table class="lignes">
        <thead><tr><th>Désignation</th><th class="num">Quantité</th><th>Unité</th><th class="num">Prix unitaire</th><th class="num">Total</th></tr></thead>
        <tbody>
            @foreach ($bon->lignes as $l)
                <tr>
                    <td>{{ $l->designation }}</td>
                    <td class="num">{{ \App\Support\Stock\Qty::format($l->quantite_commandee) }}</td>
                    <td>{{ $l->unite }}</td>
                    <td class="num">{{ \App\Support\Facturation\Money::fcfa($l->prix_unitaire) }}</td>
                    <td class="num">{{ \App\Support\Facturation\Money::fcfa($l->total_ligne) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot><tr class="total"><td colspan="4" class="num">Total</td><td class="num">{{ \App\Support\Facturation\Money::fcfa($bon->total) }}</td></tr></tfoot>
    </table>

    @if ($bon->conditions)<div class="bloc"><h2>Conditions</h2><p>{{ $bon->conditions }}</p></div>@endif
    @if ($bon->notes)<div class="bloc"><h2>Notes</h2><p>{{ $bon->notes }}</p></div>@endif

    <div class="pied">{{ $societe['raison_sociale'] ?? '' }} · {{ $bon->reference() }} · page <span class="page"></span></div>
</body>
</html>
