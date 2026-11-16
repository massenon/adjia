<?php

namespace App\Services\Chat;

use App\Models\Chat\ChatKbArticle;
use App\Models\Chat\ChatKbCategory;
use App\Support\Crm\Csv;
use Illuminate\Support\Str;

/**
 * Export et import CSV de la base de connaissances (séparateur « ; », UTF-8 avec BOM pour Excel).
 * Export : toute cellule commençant par = + - @ est neutralisée (injection de formule). Import : validation ligne par
 * ligne, rien n'est écrit si le fichier est mal formé ; les articles importés sont marqués « à valider ».
 */
class KbCsv
{
    public const COLONNES = [
        'cle' => 'Clé', 'categorie' => 'Catégorie', 'titre' => 'Titre', 'question' => 'Question', 'variantes' => 'Variantes (séparées par |)',
        'reponse' => 'Réponse', 'details' => 'Détails', 'mots_cles' => 'Mots-clés (séparés par |)',
        'actions' => 'Boutons (devis | whatsapp | suivi | rappel | transfert | lien:/chemin:Libellé)',
        'statut' => 'Statut (publie ou brouillon)', 'priorite' => 'Priorité (1 à 10)',
    ];

    public const MAX_LIGNES = 500;

    public function exporter($flux): void
    {
        fwrite($flux, "\xEF\xBB\xBF");
        fputcsv($flux, array_values(self::COLONNES), Csv::SEPARATEUR);
        foreach (ChatKbArticle::with('categorie')->orderBy('ordre')->orderBy('id')->cursor() as $a) {
            fputcsv($flux, array_map([Csv::class, 'cellule'], [
                $a->cle, $a->categorie?->nom, $a->titre, $a->question, implode(' | ', (array) $a->variantes), $a->reponse, $a->details,
                implode(' | ', (array) $a->mots_cles), $this->actionsVersTexte((array) $a->actions), $a->statut, $a->priorite,
            ]), Csv::SEPARATEUR);
        }
    }

    public function modele($flux): void
    {
        fwrite($flux, "\xEF\xBB\xBF");
        fputcsv($flux, array_values(self::COLONNES), Csv::SEPARATEUR);
        fputcsv($flux, ['', 'Devis', 'Exemple : durée d’un devis', 'En combien de temps ai-je un devis ?', 'délai devis | réponse devis', 'Texte de la réponse, en français clair. Variables possibles : {{whatsapp}}, {{telephone}}.', '', 'devis | délai', 'devis | lien:/boutique:Voir les produits', 'brouillon', 5], Csv::SEPARATEUR);
    }

    /**
     * @return array{crees: int, mis_a_jour: int, erreurs: array<int, string>}
     */
    public function importer(string $chemin): array
    {
        $rapport = ['crees' => 0, 'mis_a_jour' => 0, 'erreurs' => []];
        $flux = fopen($chemin, 'r');
        $entete = $flux ? fgetcsv($flux, 0, Csv::SEPARATEUR) : false;
        if ($entete === false) {
            return $rapport + ['erreurs' => [0 => 'Fichier vide ou illisible.']];
        }
        $entete[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $entete[0]);
        $colonnes = $this->colonnes($entete);
        foreach (['titre', 'question', 'reponse'] as $requise) {
            if (! in_array($requise, $colonnes, true)) {
                fclose($flux);

                return $rapport + ['erreurs' => [0 => 'Colonne obligatoire absente : ' . self::COLONNES[$requise] . '. Utilisez le modèle CSV.']];
            }
        }

        $lignes = [];
        $n = 1;
        while (($brut = fgetcsv($flux, 0, Csv::SEPARATEUR)) !== false) {
            $n++;
            if ($brut === [null] || count(array_filter($brut, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            if (count($lignes) >= self::MAX_LIGNES) {
                $rapport['erreurs'][$n] = 'Trop de lignes : maximum ' . self::MAX_LIGNES . ' par import.';
                break;
            }
            $donnees = [];
            foreach ($colonnes as $i => $cle) {
                if ($cle) {
                    $donnees[$cle] = Csv::cellule(trim((string) ($brut[$i] ?? '')));
                }
            }
            $erreur = $this->valider($donnees);
            $erreur ? $rapport['erreurs'][$n] = $erreur : $lignes[$n] = $donnees;
        }
        fclose($flux);

        if ($rapport['erreurs'] !== []) {
            return $rapport;
        }
        foreach ($lignes as $d) {
            $article = ($d['cle'] ?? '') !== '' ? ChatKbArticle::where('cle', $d['cle'])->first() : null;
            $article ??= new ChatKbArticle();
            $existait = $article->exists;
            $article->fill([
                'cle' => ($d['cle'] ?? '') ?: null,
                'categorie_id' => ($d['categorie'] ?? '') !== '' ? ChatKbCategory::firstOrCreate(['slug' => Str::slug($d['categorie'])], ['nom' => mb_substr($d['categorie'], 0, 120)])->id : $article->categorie_id,
                'titre' => $d['titre'], 'question' => $d['question'], 'reponse' => $d['reponse'], 'details' => ($d['details'] ?? '') ?: null,
                'variantes' => $this->liste($d['variantes'] ?? ''), 'mots_cles' => $this->liste($d['mots_cles'] ?? ''),
                'actions' => $this->actionsDepuisTexte($d['actions'] ?? ''), 'statut' => ($d['statut'] ?? '') ?: 'brouillon',
                'priorite' => (int) (($d['priorite'] ?? '') ?: 5), 'a_valider' => true,
            ])->save();
            $existait ? $rapport['mis_a_jour']++ : $rapport['crees']++;
        }

        return $rapport;
    }

    /** @return list<?string> clé de champ pour chaque colonne de l'en-tête (null si inconnue) */
    private function colonnes(array $entete): array
    {
        $index = [];
        foreach (self::COLONNES as $cle => $libelle) {
            $index[Csv::cle($libelle)] = $cle;
            $index[Csv::cle(Str::before($libelle, '('))] = $cle;
            $index[Csv::cle($cle)] = $cle;
        }

        return array_map(fn ($h) => $index[Csv::cle((string) $h)] ?? $index[Csv::cle(Str::before((string) $h, '('))] ?? null, $entete);
    }

    private function valider(array $d): ?string
    {
        foreach (['titre' => 190, 'question' => 255] as $champ => $max) {
            if (($d[$champ] ?? '') === '' || mb_strlen($d[$champ]) > $max) {
                return 'Le champ « ' . $champ . ' » est obligatoire (' . $max . ' caractères maximum).';
            }
        }
        if (($d['reponse'] ?? '') === '' || mb_strlen($d['reponse']) > 2000) {
            return 'La réponse est obligatoire (2000 caractères maximum).';
        }
        if (mb_strlen($d['details'] ?? '') > 5000) {
            return 'Les détails dépassent 5000 caractères.';
        }
        if (($d['statut'] ?? '') !== '' && ! isset(ChatKbArticle::STATUTS[$d['statut']])) {
            return 'Statut invalide (publie ou brouillon).';
        }
        if (($d['priorite'] ?? '') !== '' && (! ctype_digit($d['priorite']) || $d['priorite'] < 1 || $d['priorite'] > 10)) {
            return 'La priorité doit être un nombre de 1 à 10.';
        }
        if (($d['cle'] ?? '') !== '' && ! preg_match('/^[a-z0-9_-]{1,80}$/', $d['cle'])) {
            return 'La clé ne peut contenir que des minuscules, chiffres, tirets et underscores.';
        }
        if ($d['actions'] ?? '') {
            foreach (explode('|', $d['actions']) as $texte) {
                if ($this->action(trim($texte)) === null) {
                    return 'Bouton non reconnu : « ' . mb_substr(trim($texte), 0, 60) . ' ».';
                }
            }
        }

        return null;
    }

    /** @return list<string> */
    private function liste(string $texte): array
    {
        return array_values(array_filter(array_map(fn ($v) => mb_substr(trim($v), 0, 160), explode('|', $texte)), fn ($v) => $v !== ''));
    }

    /** @return list<array<string, string>> */
    private function actionsDepuisTexte(string $texte): array
    {
        return array_values(array_filter(array_map(fn ($t) => $this->action(trim($t)), explode('|', $texte))));
    }

    /** « devis », « whatsapp », « suivi », « rappel », « transfert » ou « lien:/chemin:Libellé ». */
    private function action(string $texte): ?array
    {
        if ($texte === '') {
            return null;
        }
        if (in_array($texte, ['devis', 'whatsapp', 'suivi', 'rappel', 'transfert'], true)) {
            return ['type' => $texte];
        }
        if (preg_match('~^lien:(/(?!/)[^\s<>"\':]*):(.{1,40})$~u', $texte, $m)) {
            return ['type' => 'lien', 'url' => $m[1], 'label' => $m[2]];
        }

        return null;
    }

    private function actionsVersTexte(array $actions): string
    {
        return implode(' | ', array_map(fn ($a) => ($a['type'] ?? '') === 'lien' ? 'lien:' . $a['url'] . ':' . ($a['label'] ?? '') : (string) ($a['type'] ?? ''), $actions));
    }
}
