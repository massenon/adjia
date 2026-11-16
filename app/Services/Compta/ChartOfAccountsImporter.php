<?php

namespace App\Services\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Models\Compta\Compte;
use Illuminate\Support\Facades\DB;

/**
 * Import IDEMPOTENT du plan comptable SYSCOHADA révisé fourni par le client (database/data/syscohada_plan_comptable.csv,
 * séparateur « ; », UTF-8, colonnes Code;Libellé). Clé = code : relancer l'import met à jour sans jamais créer de doublon.
 *
 * - classe = premier chiffre du code ; parent = plus long préfixe existant dans le plan ; niveau = profondeur dans cet arbre ;
 * - type : 411… client, 401… fournisseur (comptes auxiliaires, lettrables avec 40… et 41…), sinon général ;
 * - imputable : les classes et comptes à 1 ou 2 chiffres sont des regroupements ;
 * - les libellés sont repris tels quels (jamais tronqués ni corrigés) ; un sous-compte créé par l'utilisateur et un compte
 *   ré-importé ne sont jamais écrasés : l'activation choisie par l'utilisateur est conservée.
 */
class ChartOfAccountsImporter
{
    public const FICHIER = 'database/data/syscohada_plan_comptable.csv';

    /** @return array{lus: int, crees: int, mis_a_jour: int, conserves: int} */
    public function importer(?string $chemin = null): array
    {
        $comptes = $this->lire($chemin ?? base_path(self::FICHIER));
        $codes = array_keys($comptes);
        sort($codes, SORT_STRING);
        $existe = array_flip($codes);

        // Parent et niveau, du plus court code au plus long (un parent est toujours traité avant ses enfants).
        $niveaux = [];
        $parents = [];
        usort($codes, fn ($a, $b) => strlen($a) <=> strlen($b) ?: strcmp($a, $b));
        foreach ($codes as $code) {
            $parents[$code] = null;
            for ($n = strlen($code) - 1; $n >= 1; $n--) {
                if (isset($existe[substr($code, 0, $n)])) {
                    $parents[$code] = substr($code, 0, $n);
                    break;
                }
            }
            $niveaux[$code] = $parents[$code] === null ? 1 : $niveaux[$parents[$code]] + 1;
        }

        $avant = Compte::pluck('source', 'code')->all();
        $crees = $maj = $conserves = 0;

        DB::transaction(function () use ($comptes, $parents, $niveaux, $avant, &$crees, &$maj, &$conserves) {
            $ids = Compte::pluck('id', 'code')->all();
            $parNiveau = [];
            foreach (array_keys($comptes) as $code) {
                $parNiveau[$niveaux[$code]][] = $code;
            }
            ksort($parNiveau);

            foreach ($parNiveau as $codesNiveau) {
                $lignes = [];
                foreach ($codesNiveau as $code) {
                    if (($avant[$code] ?? null) === 'utilisateur') {
                        $conserves++;
                        continue;
                    }
                    isset($avant[$code]) ? $maj++ : $crees++;
                    $lignes[] = $this->ligne($code, $comptes[$code], $niveaux[$code], $parents[$code] === null ? null : $ids[$parents[$code]]);
                }
                foreach (array_chunk($lignes, 300) as $paquet) {
                    // « actif » n'est pas dans la liste mise à jour : le choix de l'utilisateur est conservé.
                    Compte::upsert($paquet, ['code'], ['libelle', 'classe', 'niveau', 'parent_id', 'type', 'lettrable', 'imputable', 'source', 'updated_at']);
                }
                $ids = Compte::pluck('id', 'code')->all();
            }
        });

        return ['lus' => count($comptes), 'crees' => $crees, 'mis_a_jour' => $maj, 'conserves' => $conserves];
    }

    private function ligne(string $code, string $libelle, int $niveau, ?int $parentId): array
    {
        return [
            'code' => $code,
            'libelle' => $libelle,
            'classe' => (int) $code[0],
            'niveau' => $niveau,
            'parent_id' => $parentId,
            'type' => self::typePour($code),
            'lettrable' => self::lettrablePour($code),
            'imputable' => strlen($code) >= 3,
            'actif' => true,
            'source' => 'syscohada',
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    public static function typePour(string $code): string
    {
        return match (true) {
            str_starts_with($code, '411') => Compte::CLIENT,
            str_starts_with($code, '401') => Compte::FOURNISSEUR,
            default => Compte::GENERAL,
        };
    }

    public static function lettrablePour(string $code): bool
    {
        return str_starts_with($code, '40') || str_starts_with($code, '41');
    }

    /** @return array<string, string> code => libellé, dans l'ordre du fichier */
    private function lire(string $chemin): array
    {
        if (! is_file($chemin) || ($fichier = fopen($chemin, 'r')) === false) {
            throw new ComptaException('Le fichier du plan comptable est introuvable : ' . $chemin);
        }
        $comptes = [];
        $premiere = true;
        while (($champs = fgetcsv($fichier, 0, ';')) !== false) {
            if ($premiere) {
                $premiere = false;
                if (isset($champs[0])) {
                    $champs[0] = preg_replace('/^\xEF\xBB\xBF/', '', $champs[0]);
                }
                if (strcasecmp(trim((string) $champs[0]), 'Code') === 0) {
                    continue;
                }
            }
            $code = trim((string) ($champs[0] ?? ''));
            $libelle = trim((string) ($champs[1] ?? ''));
            if ($code === '' || ! ctype_digit($code) || $code[0] === '0' || $libelle === '') {
                continue; // ligne vide ou invalide : ignorée sans bloquer l'import
            }
            $comptes[$code] = $libelle;
        }
        fclose($fichier);

        return $comptes;
    }
}
