@extends('admin.master')
@section('title', $title)
@section('content')
    @include('admin.pages.stock._nav', ['titre' => $title, 'actif' => 'articles'])

    <div class="stk-grille-2 mb-30">
        <section class="adm-card" aria-labelledby="imp-titre">
            <h2 class="adm-card__title" id="imp-titre">Importer un fichier CSV</h2>
            <p>Chaque ligne est vérifiée séparément : les lignes valides sont enregistrées, les autres sont listées dans le rapport avec leur numéro de ligne. La <strong>référence</strong> sert de clé : une référence existante est mise à jour, sinon l’article est créé. Les catégories inconnues sont créées ; les unités doivent déjà exister.</p>
            <p><a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.stock.articles.modele') }}"><i class="fas fa-download" aria-hidden="true"></i> Télécharger le modèle</a></p>
            <form method="post" action="{{ route('admin.stock.articles.import.store') }}" enctype="multipart/form-data" novalidate>
                @csrf
                <div class="tf-field">
                    <label for="fichier">Fichier CSV (2 Mo max, {{ $max }} lignes max) *</label>
                    <input id="fichier" type="file" name="fichier" accept=".csv,text/csv,text/plain" required @error('fichier') aria-invalid="true" aria-describedby="fichier-e" @enderror>
                    @error('fichier')<span class="tf-error" id="fichier-e">{{ $message }}</span>@enderror
                    <span class="tf-hint">Séparateur « ; » ou « , », encodage UTF-8 (ou Windows-1252). Le stock initial se saisit ensuite par un mouvement d’entrée ou un inventaire.</span>
                </div>
                <button type="submit" class="tf-btn btn-primary">Importer</button>
            </form>
        </section>

        <section class="adm-card" aria-labelledby="rap-titre" aria-live="polite">
            <h2 class="adm-card__title" id="rap-titre">Rapport du dernier import</h2>
            @if ($rapport)
                <ul class="adm-list">
                    <li><span>Articles créés</span><strong>{{ $rapport['crees'] }}</strong></li>
                    <li><span>Articles mis à jour</span><strong>{{ $rapport['mis_a_jour'] }}</strong></li>
                    <li><span>Lignes en erreur</span><strong>{{ count($rapport['erreurs']) }}</strong></li>
                </ul>
                @if ($rapport['erreurs'])
                    <div class="table-responsive mt-3">
                        <table class="table fact-table">
                            <caption class="adm-sr-only">Lignes refusées</caption>
                            <thead><tr><th scope="col">Ligne</th><th scope="col">Problème</th></tr></thead>
                            <tbody>@foreach ($rapport['erreurs'] as $e)<tr><td>{{ $e['ligne'] }}</td><td>{{ $e['message'] }}</td></tr>@endforeach</tbody>
                        </table>
                    </div>
                @endif
            @else
                <p class="fact-vide">Aucun import dans cette session.</p>
            @endif
        </section>
    </div>
@endsection
