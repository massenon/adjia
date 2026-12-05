<?php

namespace App\Services\Chat;

use App\Models\Admin\Category;
use App\Models\Admin\Product;
use App\Models\Chat\ChatKbArticle;
use App\Models\Faq;
use App\Models\Formation;
use Illuminate\Support\Facades\Cache;

/**
 * Recherche sans dépendance externe dans la base de connaissances, les FAQ, les produits actifs, les catégories et les
 * formations publiées. Score de type BM25/TF-IDF : chaque mot de la question pèse selon sa rareté (idf) et selon le
 * champ où il apparaît (titre/variantes > mots-clés > texte). Le « score de confiance » (0 à 1) est la part du poids
 * de la question retrouvée dans le document ; les fautes de frappe légères sont tolérées (distance d'édition).
 */
class Retriever
{
    private const POIDS = ['titre' => 1.0, 'variantes' => 1.0, 'mots' => 0.85, 'categorie' => 0.5, 'corps' => 0.35];

    /** Poids par type de source : la base de connaissances prime sur les fiches du catalogue. */
    private const TYPES = ['kb' => 1.0, 'faq' => 0.95, 'formation' => 0.92, 'categorie' => 0.9, 'produit' => 0.88];

    public function __construct(private FrenchTextNormalizer $normalizer)
    {
    }

    /**
     * @param list<string>|null $types Restreint les sources (ex. ['produit']).
     * @return list<array{type: string, id: int, titre: string, score: float, doc: array}> triés par score décroissant
     */
    public function search(string $requete, int $limite = 5, ?array $types = null): array
    {
        $jetons = array_values(array_unique($this->normalizer->tokens($requete)));
        if ($jetons === []) {
            return [];
        }
        $index = $this->index();
        $jetons = array_values(array_unique(array_map(fn ($t) => $this->corriger($t, $index['vocabulaire']), $jetons)));

        $total = 0.0;
        foreach ($jetons as $t) {
            $total += $index['idf'][$t] ?? $index['idf_inconnu'] * 0.35;
        }
        if ($total <= 0) {
            return [];
        }

        $scores = [];
        foreach ($jetons as $t) {
            foreach ($index['postings'][$t] ?? [] as $i => $poids) {
                $scores[$i] = ($scores[$i] ?? 0) + $index['idf'][$t] * $poids;
            }
        }

        $resultats = [];
        foreach ($scores as $i => $masse) {
            $doc = $index['docs'][$i];
            if ($types !== null && ! in_array($doc['type'], $types, true)) {
                continue;
            }
            $confiance = min(1.0, $masse / $total) * self::TYPES[$doc['type']] * (1 + 0.02 * (min(10, $doc['priorite']) - 5));
            $resultats[] = ['type' => $doc['type'], 'id' => $doc['id'], 'titre' => $doc['titre'], 'score' => round(min(1.0, $confiance), 3), 'doc' => $doc];
        }
        usort($resultats, fn ($a, $b) => $b['score'] <=> $a['score'] ?: $a['id'] <=> $b['id']);

        return array_slice($resultats, 0, $limite);
    }

    /** Remplace un mot inconnu par le mot du vocabulaire le plus proche (1 faute, 2 pour les mots longs). */
    private function corriger(string $mot, array $vocabulaire): string
    {
        if (isset($vocabulaire[$mot]) || strlen($mot) < 6) {
            return $mot;
        }
        $tolerance = strlen($mot) >= 10 ? 2 : 1;
        $meilleur = $mot;
        $distanceMin = $tolerance + 1;
        foreach ($vocabulaire as $candidat => $_) {
            $candidat = (string) $candidat;
            if ($candidat[0] !== $mot[0] || abs(strlen($candidat) - strlen($mot)) > $tolerance) {
                continue;
            }
            $d = levenshtein($mot, $candidat);
            if ($d < $distanceMin) {
                $distanceMin = $d;
                $meilleur = $candidat;
            }
        }

        return $meilleur;
    }

    /** Index en mémoire (mis en cache : la base de connaissances l'invalide à chaque enregistrement). */
    private function index(): array
    {
        return Cache::remember('chat.corpus', (int) config('chat.cache_secondes'), fn () => $this->construire());
    }

    private function construire(): array
    {
        $docs = [];
        foreach (ChatKbArticle::publies()->with('categorie')->get() as $a) {
            $docs[] = $this->doc('kb', $a->id, $a->titre, [
                'titre' => $a->titre,
                'variantes' => array_merge([$a->question], (array) $a->variantes),
                'mots' => (array) $a->mots_cles,
                'categorie' => [$a->categorie?->nom ?? ''],
                'corps' => [$a->reponse, (string) $a->details],
            ], (int) $a->priorite);
        }
        foreach (Faq::all() as $f) {
            $q = trim((string) ($f->question_fr ?: $f->question));
            $docs[] = $this->doc('faq', $f->id, $q, ['titre' => $q, 'corps' => [strip_tags((string) ($f->answer_fr ?: $f->answer))]], 5);
        }
        $categories = Category::where('Status', 1)->get();
        foreach ($categories as $c) {
            $nom = (string) ($c->fr_Category_Name ?: $c->en_Category_Name);
            $docs[] = $this->doc('categorie', $c->id, $nom, ['titre' => $nom, 'corps' => [(string) ($c->fr_Description ?: $c->en_Description)]], 5, ['slug' => $c->getRouteKey()]);
        }
        $nomCategorie = $categories->mapWithKeys(fn ($c) => [$c->id => (string) ($c->fr_Category_Name ?: $c->en_Category_Name)]);
        $colonnes = ['id', 'Category_Id', 'en_Product_Name', 'fr_Product_Name', 'en_Product_Slug', 'Price', 'Discount_Price', 'price_from', 'Primary_Image', 'fr_About', 'en_About'];
        foreach (Product::where('Status', 1)->get($colonnes) as $p) {
            $nom = (string) ($p->fr_Product_Name ?: $p->en_Product_Name);
            $docs[] = $this->doc('produit', $p->id, $nom, [
                'titre' => $nom,
                'categorie' => [$nomCategorie[$p->Category_Id] ?? ''],
                'corps' => [mb_substr(strip_tags((string) ($p->fr_About ?: $p->en_About)), 0, 400)],
            ], 5, ['slug' => $p->en_Product_Slug, 'prix' => (float) ($p->Discount_Price > 0 ? $p->Discount_Price : $p->Price), 'a_partir_de' => (bool) $p->price_from, 'image' => $p->Primary_Image]);
        }
        foreach (Formation::publiees()->get() as $f) {
            $docs[] = $this->doc('formation', $f->id, $f->titre, [
                'titre' => $f->titre, 'mots' => ['formation', 'apprendre', 'atelier'], 'corps' => [(string) $f->resume, (string) $f->objectifs],
            ], 5, ['slug' => $f->slug]);
        }

        return $this->indexer($docs);
    }

    private function doc(string $type, int $id, string $titre, array $champs, int $priorite, array $extra = []): array
    {
        $tokens = [];
        foreach ($champs as $champ => $textes) {
            foreach ((array) $textes as $texte) {
                foreach ($this->normalizer->tokens((string) $texte) as $t) {
                    $tokens[$t] = max($tokens[$t] ?? 0, self::POIDS[$champ]);
                }
            }
        }

        return ['type' => $type, 'id' => $id, 'titre' => $titre, 'priorite' => $priorite, 'extra' => $extra, 'tokens' => $tokens];
    }

    private function indexer(array $docs): array
    {
        $postings = [];
        foreach ($docs as $i => $doc) {
            foreach ($doc['tokens'] as $t => $poids) {
                $postings[$t][$i] = $poids;
            }
            $docs[$i]['tokens'] = [];
        }
        $n = max(1, count($docs));
        $idf = [];
        foreach ($postings as $t => $liste) {
            $idf[$t] = log(1 + ($n - count($liste) + 0.5) / (count($liste) + 0.5));
        }

        return ['docs' => $docs, 'postings' => $postings, 'idf' => $idf, 'idf_inconnu' => log(1 + $n), 'vocabulaire' => array_fill_keys(array_keys($postings), true)];
    }
}
