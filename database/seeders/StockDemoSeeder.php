<?php

namespace Database\Seeders;

use App\Models\Stock\Article;
use App\Models\Stock\Categorie;
use App\Models\Stock\Emplacement;
use App\Models\Stock\Fournisseur;
use App\Models\Stock\Mouvement;
use App\Models\Stock\Unite;
use App\Services\Stock\BomService;
use App\Services\Stock\StockService;
use App\Services\Stock\SupplierPriceService;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Données de DÉMONSTRATION, uniquement en local ou en test : catégories, quelques articles génériques marqués « démo »,
 * deux fournisseurs fictifs et une nomenclature. Aucune donnée réelle. Refuse de tourner ailleurs (jamais en production).
 */
class StockDemoSeeder extends Seeder
{
    public function run()
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Le jeu de démonstration du stock ne peut être chargé qu’en environnement local ou de test.');
        }

        $this->call(StockDefaultsSeeder::class);
        $atelier = Emplacement::where('code', 'atelier')->firstOrFail();
        $unite = fn (string $code) => Unite::where('code', $code)->firstOrFail()->id;

        $categories = collect(['Acrylique', 'Bois / MDF', 'LED et électricité', 'Vinyle', 'Résine', 'Métaux', 'Consommables'])
            ->mapWithKeys(fn ($nom) => [$nom => Categorie::firstOrCreate(['nom' => $nom])->id]);

        // [référence, nom, type, catégorie, unité de stock, unité d'achat, coefficient, seuil, point de commande, cible, stock initial, coût par unité de stock]
        $articles = [
            ['DEMO-ACR-3', 'Plaque acrylique 3 mm — démo', 'matiere_premiere', 'Acrylique', 'feuille', 'feuille', 1, 5, 8, 20, 12, 18000],
            ['DEMO-MDF-18', 'Panneau MDF 18 mm — démo', 'matiere_premiere', 'Bois / MDF', 'feuille', 'feuille', 1, 4, 6, 15, 3, 12500],
            ['DEMO-LED-12', 'Ruban LED 12 V — démo', 'matiere_premiere', 'LED et électricité', 'metre', 'rouleau', 5, 10, 20, 50, 0, 1500],
            ['DEMO-VIN-BL', 'Vinyle adhésif blanc — démo', 'matiere_premiere', 'Vinyle', 'm2', 'rouleau', 25, 10, 15, 50, 30, 2200],
            ['DEMO-COL-01', 'Colle contact — démo', 'consommable', 'Consommables', 'litre', 'litre', 1, 2, 3, 10, 6, 4500],
            ['DEMO-TRO-01', 'Trophée acrylique — démo', 'produit_fini', 'Acrylique', 'piece', 'piece', 1, 0, 0, 0, 0, 0],
        ];
        $stock = app(StockService::class);
        foreach ($articles as [$reference, $nom, $type, $categorie, $stockUnite, $achatUnite, $coefficient, $seuil, $point, $cible, $initial, $cout]) {
            $article = Article::firstOrCreate(['reference' => $reference], [
                'nom' => $nom, 'type' => $type, 'categorie_id' => $categories[$categorie], 'unite_stock_id' => $unite($stockUnite), 'unite_achat_id' => $unite($achatUnite),
                'coefficient_achat' => $coefficient, 'seuil_minimum' => $seuil, 'point_commande' => $point, 'quantite_cible' => $cible,
                'notes' => 'Article de démonstration : à supprimer avant la mise en production.',
            ]);
            if ($article->wasRecentlyCreated && $initial > 0) {
                $stock->entree($article->id, $atelier->id, (string) $initial, Mouvement::ENTREE_ACHAT, ['cout' => $cout, 'motif' => 'Stock initial de démonstration', 'cle' => 'demo:' . $reference]);
            }
        }

        $prix = app(SupplierPriceService::class);
        $a = Fournisseur::firstOrCreate(['raison_sociale' => 'Fournisseur démo A'], ['contact' => 'Contact démo', 'ville' => 'Ville démo', 'pays' => 'Bénin', 'delai_moyen_jours' => 7]);
        $b = Fournisseur::firstOrCreate(['raison_sociale' => 'Fournisseur démo B'], ['ville' => 'Ville démo', 'pays' => 'Bénin', 'delai_moyen_jours' => 14]);
        foreach ([['DEMO-ACR-3', $a, 18000, true], ['DEMO-ACR-3', $b, 17500, false], ['DEMO-MDF-18', $a, 12500, true], ['DEMO-LED-12', $b, 7500, true]] as [$reference, $fournisseur, $montant, $prefere]) {
            $prix->definir(Article::where('reference', $reference)->firstOrFail(), $fournisseur, ['prix_unitaire' => $montant, 'prefere' => $prefere]);
        }

        $fini = Article::where('reference', 'DEMO-TRO-01')->firstOrFail();
        app(BomService::class)->enregistrer($fini, ['nom' => 'Trophée acrylique — démo'], [
            ['composant_id' => Article::where('reference', 'DEMO-ACR-3')->value('id'), 'quantite' => '0.25', 'perte_pct' => '10'],
            ['composant_id' => Article::where('reference', 'DEMO-COL-01')->value('id'), 'quantite' => '0.05', 'perte_pct' => '0'],
        ]);
    }
}
