<?php

namespace App\Services\Stock;

use App\Models\Stock\Article;
use App\Models\Stock\Categorie;
use App\Models\Stock\Unite;
use App\Support\Crm\Csv;
use App\Support\Stock\ArticleRules;
use App\Support\Stock\Qty;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Import et export CSV des articles : UTF-8 avec BOM, séparateur « ; », en-têtes français. À l'import, chaque ligne est
 * validée séparément (les lignes valides sont enregistrées, les autres listées dans le rapport) ; la référence sert de clé
 * (création ou mise à jour). À l'export, les cellules commençant par = + - @ sont neutralisées (injection de formule).
 */
class ArticleCsv
{
    public const MAX_LIGNES = 5000;

    /** Champ => libellé d'en-tête (import et export). */
    public const COLONNES = [
        'reference' => 'Référence', 'nom' => 'Nom', 'type' => 'Type', 'categorie' => 'Catégorie', 'unite_stock' => 'Unité de stock',
        'unite_achat' => 'Unité d’achat', 'coefficient_achat' => 'Coefficient d’achat', 'seuil_minimum' => 'Seuil minimum',
        'point_commande' => 'Point de commande', 'quantite_cible' => 'Quantité cible', 'actif' => 'Actif', 'notes' => 'Notes',
    ];

    public function modele(): StreamedResponse
    {
        return $this->flux(function ($sortie) {
            $this->ligne($sortie, array_values(self::COLONNES));
            $this->ligne($sortie, ['EXEMPLE-001', 'Exemple de plaque (à remplacer)', 'Matière première', 'Acrylique', 'feuille', 'feuille', '1', '5', '10', '20', 'oui', '']);
        }, 'modele-import-articles.csv');
    }

    public function exporter(Builder $requete, string $nomFichier): StreamedResponse
    {
        return $this->flux(function ($sortie) use ($requete) {
            $this->ligne($sortie, array_merge(array_values(self::COLONNES), ['Stock total', 'Coût moyen (FCFA)', 'Valeur du stock (FCFA)']));
            $requete->with(['categorie:id,nom', 'uniteStock:id,code', 'uniteAchat:id,code'])->chunk(500, function ($articles) use ($sortie) {
                foreach ($articles as $a) {
                    $total = Qty::norm((string) ($a->stock_total ?? '0'));
                    $this->ligne($sortie, [
                        $a->reference, $a->nom, $a->libelleType(), $a->categorie?->nom, $a->uniteStock->code, $a->uniteAchat?->code, Qty::format($a->coefficient_achat),
                        Qty::format($a->seuil_minimum), Qty::format($a->point_commande), Qty::format($a->quantite_cible), $a->actif ? 'oui' : 'non', $a->notes,
                        Qty::format($total), $a->cmp, Qty::valeur($total, $a->cmp),
                    ]);
                }
            });
        }, $nomFichier);
    }

    /**
     * @return array{crees: int, mis_a_jour: int, erreurs: array<int, array{ligne: int, message: string}>}
     */
    public function importer(string $chemin): array
    {
        $rapport = ['crees' => 0, 'mis_a_jour' => 0, 'erreurs' => []];
        $lignes = $this->lire($chemin);
        $unites = Unite::get()->flatMap(fn (Unite $u) => [Csv::cle($u->code) => $u->id, Csv::cle($u->libelle) => $u->id, Csv::cle($u->symbole) => $u->id]);
        $types = collect(Article::TYPES)->flatMap(fn ($libelle, $cle) => [Csv::cle($cle) => $cle, Csv::cle($libelle) => $cle]);

        foreach ($lignes as $numero => $ligne) {
            $erreur = $this->traiter($ligne, $unites, $types, $rapport);
            if ($erreur !== null) {
                $rapport['erreurs'][] = ['ligne' => $numero, 'message' => $erreur];
            }
        }

        return $rapport;
    }

    /** @return string|null message d'erreur, ou null si la ligne a été enregistrée */
    private function traiter(array $ligne, $unites, $types, array &$rapport): ?string
    {
        $uniteStock = $unites[Csv::cle($ligne['unite_stock'])] ?? null;
        $uniteAchat = $ligne['unite_achat'] !== '' ? ($unites[Csv::cle($ligne['unite_achat'])] ?? 0) : null;
        $existant = $ligne['reference'] !== '' ? Article::where('reference', $ligne['reference'])->first() : null;

        $donnees = [
            'reference' => $ligne['reference'],
            'nom' => $ligne['nom'],
            'type' => $types[Csv::cle($ligne['type'])] ?? $ligne['type'],
            'unite_stock_id' => $uniteStock,
            'unite_achat_id' => $uniteAchat,
            'coefficient_achat' => $ligne['coefficient_achat'] !== '' ? str_replace(',', '.', $ligne['coefficient_achat']) : null,
            'seuil_minimum' => str_replace(',', '.', $ligne['seuil_minimum']) ?: null,
            'point_commande' => str_replace(',', '.', $ligne['point_commande']) ?: null,
            'quantite_cible' => str_replace(',', '.', $ligne['quantite_cible']) ?: null,
            'actif' => ! in_array(Csv::cle($ligne['actif']), ['non', '0', 'false', 'inactif'], true),
            'notes' => $ligne['notes'] ?: null,
        ];
        $validateur = Validator::make($donnees, ArticleRules::regles($existant?->id), ArticleRules::messages());
        if ($validateur->fails()) {
            return $validateur->errors()->first();
        }

        $donnees['categorie_id'] = $ligne['categorie'] !== '' ? Categorie::firstOrCreate(['nom' => mb_substr($ligne['categorie'], 0, 120)])->id : null;
        $donnees['coefficient_achat'] = $donnees['coefficient_achat'] ?? 1;
        foreach (['seuil_minimum', 'point_commande', 'quantite_cible'] as $champ) {
            $donnees[$champ] = Qty::norm($donnees[$champ] ?? '0');
        }
        if ($existant) {
            $existant->update($donnees);
            $rapport['mis_a_jour']++;
        } else {
            Article::create($donnees);
            $rapport['crees']++;
        }

        return null;
    }

    /**
     * Lit le fichier : séparateur détecté (; ou ,), BOM retiré, encodage converti en UTF-8, en-têtes reconnus sans tenir compte des accents.
     *
     * @return array<int, array<string, string>> lignes indexées par numéro de ligne du fichier
     */
    private function lire(string $chemin): array
    {
        $contenu = (string) file_get_contents($chemin);
        $contenu = preg_replace('/^\xEF\xBB\xBF/', '', $contenu);
        if (! mb_check_encoding($contenu, 'UTF-8')) {
            $contenu = mb_convert_encoding($contenu, 'UTF-8', 'Windows-1252');
        }
        $premiere = (string) strtok($contenu, "\n");
        $separateur = substr_count($premiere, ';') >= substr_count($premiere, ',') ? ';' : ',';

        $flux = fopen('php://temp', 'r+');
        fwrite($flux, $contenu);
        rewind($flux);
        $entetes = array_map(fn ($e) => Csv::cle((string) $e), (array) fgetcsv($flux, 0, $separateur));
        $champs = array_map(fn ($libelle) => Csv::cle($libelle), self::COLONNES);
        $index = [];
        foreach (array_keys(self::COLONNES) as $champ) {
            $position = array_search($champs[$champ], $entetes, true);
            $index[$champ] = $position === false ? null : $position;
        }

        $resultat = [];
        $numero = 1;
        while (($cellules = fgetcsv($flux, 0, $separateur)) !== false && count($resultat) < self::MAX_LIGNES) {
            $numero++;
            if ($cellules === [null] || ! array_filter($cellules, fn ($c) => trim((string) $c) !== '')) {
                continue;
            }
            $resultat[$numero] = array_map(fn ($position) => $position === null ? '' : trim((string) ($cellules[$position] ?? '')), $index);
        }
        fclose($flux);

        return $resultat;
    }

    private function flux(callable $ecrire, string $nomFichier): StreamedResponse
    {
        return response()->streamDownload(function () use ($ecrire) {
            $sortie = fopen('php://output', 'w');
            fwrite($sortie, "\xEF\xBB\xBF");
            $ecrire($sortie);
            fclose($sortie);
        }, $nomFichier, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function ligne($sortie, array $cellules): void
    {
        fputcsv($sortie, array_map([Csv::class, 'cellule'], $cellules), Csv::SEPARATEUR);
    }
}
