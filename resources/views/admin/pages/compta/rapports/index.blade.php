@extends('admin.master', ['menu' => 'comptabilite', 'submenu' => 'compta-rapports'])
@section('title', $title)
@section('content')
    @include('admin.pages.compta._nav', ['titre' => $title, 'actif' => 'rapports'])

    <p class="cpt-mention" role="note">{{ $mention }}</p>

    <div class="cpt-rapports mb-4">
        @php
            $descriptions = [
                'journal' => 'Toutes les écritures validées, par journal et par période.',
                'grand-livre' => 'Le détail d’un compte, avec le solde après chaque ligne.',
                'balance' => 'Pour chaque compte : mouvements et soldes ; totaux équilibrés.',
                'balance-clients' => 'Ce que chaque client vous doit, selon la comptabilité.',
                'balance-fournisseurs' => 'Ce que vous devez à chaque fournisseur.',
                'agee-clients' => 'Créances clients par ancienneté (0-30, 31-60, 61-90, plus de 90 jours).',
                'agee-fournisseurs' => 'Dettes fournisseurs par ancienneté.',
                'resultat' => 'Produits, charges et résultat par rubriques (état de gestion).',
                'bilan' => 'Actif et passif simplifiés par rubriques (état de gestion).',
                'tva' => 'TVA collectée − TVA déductible, avec le détail par pièce et le crédit reporté.',
                'tresorerie' => 'Mouvements d’un compte de caisse, de banque ou de Mobile Money.',
            ];
        @endphp
        @foreach ($types as $cle => $libelle)
            <a class="adm-card" href="{{ route('admin.compta.rapports.show', $cle) }}">
                <h2 class="adm-card__title h6">{{ $libelle }}</h2>
                <p class="mb-0 text-muted">{{ $descriptions[$cle] ?? '' }}</p>
            </a>
        @endforeach
    </div>

    @can('compta-exporter')
        <section class="adm-card" aria-labelledby="fec-titre">
            <h2 class="adm-card__title" id="fec-titre">Export du journal pour l’expert-comptable (format FEC-like)</h2>
            <p>Fichier CSV de toutes les écritures validées, une ligne par ligne d’écriture, avec les colonnes inspirées du Fichier des Écritures Comptables : code et libellé du journal, numéro et date d’écriture, compte, compte auxiliaire, pièce, libellé, débit, crédit, lettrage, date de validation. Ce n’est pas un FEC réglementaire.</p>
            <form method="get" action="{{ route('admin.compta.rapports.fec') }}" class="cpt-filtres">
                <div class="tf-field"><label for="fec-ex">Exercice</label><select id="fec-ex" name="exercice_id"><option value="">Tous</option>@foreach ($exercices as $x)<option value="{{ $x->id }}">{{ $x->libelle }}</option>@endforeach</select></div>
                <div class="tf-field"><label for="fec-du">Du</label><input id="fec-du" type="date" name="du"></div>
                <div class="tf-field"><label for="fec-au">au</label><input id="fec-au" type="date" name="au"></div>
                <button class="tf-btn btn-primary"><i class="fas fa-file-csv" aria-hidden="true"></i> Exporter le journal</button>
            </form>
        </section>
    @endcan
@endsection
