<?php

namespace App\Services\Facturation;

use App\Models\Setting;
use App\Support\Facturation\ProForma;
use Illuminate\Support\Facades\DB;

/**
 * Paramètres société de la facturation (table fact_parametres, éditables en administration).
 * Tant qu'une valeur n'a pas été saisie, l'identité du site (réglages généraux) sert de valeur par défaut ;
 * aucun identifiant fiscal (IFU, RCCM) n'est jamais deviné : il reste vide jusqu'à saisie.
 */
class Parametres
{
    /** Clés enregistrées et leur valeur par défaut propre à la facturation. */
    public const DEFAUTS = [
        'raison_sociale' => '',
        'adresse' => '',
        'telephone' => '',
        'email' => '',
        'ifu' => '',
        'rccm' => '',
        'coordonnees_bancaires' => '',
        'mobile_money' => '',
        'tva_active' => '1',
        'tva_taux' => '18',
        'mention_sans_tva' => 'TVA non applicable',
        'mentions_legales' => '',
        'mention_pro_forma' => ProForma::MENTION,
        'conditions_paiement' => 'Paiement à réception de la facture pro forma, par Mobile Money, virement ou espèces.',
        'conditions_devis' => 'Devis valable pour la durée indiquée. Un acompte peut être demandé au lancement de la production.',
        'delai_echeance_jours' => '30',
        'validite_devis_jours' => '30',
        'lien_validite_jours' => '30',
        'prefixe_devis' => 'DEV',
        'prefixe_facture' => ProForma::PREFIXE,
        'prefixe_avoir' => 'AV',
        'logo' => '',
    ];

    private ?array $cache = null;

    /** @return array<string, string> */
    public function tous(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $saisis = DB::table('fact_parametres')->pluck('valeur', 'cle')->all();
        $site = Setting::whereIn('slug', ['app_title', 'address', 'state', 'country', 'call_us', 'email'])->pluck('value', 'slug');
        $heritage = [
            'raison_sociale' => (string) ($site['app_title'] ?? ''),
            'adresse' => implode(', ', array_filter([$site['address'] ?? null, $site['state'] ?? null, $site['country'] ?? null])),
            'telephone' => (string) ($site['call_us'] ?? ''),
            'email' => (string) ($site['email'] ?? ''),
        ];

        $valeurs = [];
        foreach (self::DEFAUTS as $cle => $defaut) {
            $valeurs[$cle] = isset($saisis[$cle]) ? (string) $saisis[$cle] : ($heritage[$cle] ?? $defaut);
        }

        return $this->cache = $valeurs;
    }

    public function get(string $cle): string
    {
        return $this->tous()[$cle] ?? '';
    }

    /** @param array<string, ?string> $valeurs seules les clés connues sont enregistrées */
    public function enregistrer(array $valeurs): void
    {
        $lignes = [];
        foreach (array_intersect_key($valeurs, self::DEFAUTS) as $cle => $valeur) {
            $lignes[] = ['cle' => $cle, 'valeur' => (string) $valeur, 'created_at' => now(), 'updated_at' => now()];
        }
        if ($lignes !== []) {
            DB::table('fact_parametres')->upsert($lignes, ['cle'], ['valeur', 'updated_at']);
        }
        $this->cache = null;
    }

    public function tvaActive(): bool
    {
        return $this->get('tva_active') === '1';
    }

    /** Taux de TVA par défaut, en pourcentage (texte décimal, ex. « 18 »). */
    public function tauxTva(): string
    {
        return $this->tvaActive() ? $this->get('tva_taux') : '0';
    }

    public function prefixe(string $type): string
    {
        return $this->get('prefixe_' . $type);
    }

    /** Photo des paramètres société, figée dans le document à l'émission. */
    public function societe(): array
    {
        return array_intersect_key($this->tous(), array_flip([
            'raison_sociale', 'adresse', 'telephone', 'email', 'ifu', 'rccm', 'coordonnees_bancaires', 'mobile_money', 'mentions_legales', 'mention_pro_forma', 'mention_sans_tva', 'logo',
        ]));
    }

    /** Chemin absolu du logo (réglage de facturation, sinon logo du site), ou null. */
    public function cheminLogo(?string $logo = null): ?string
    {
        $logo ??= $this->get('logo');
        $candidats = [];
        if ($logo !== '') {
            $candidats[] = public_path('uploaded_files/facturation/' . basename($logo));
        }
        $site = (string) Setting::where('slug', 'main_logo')->value('value');
        if ($logo === '' && $site !== '') {
            $candidats[] = public_path(IMG_LOGO_PATH . basename($site));
        }
        foreach ($candidats as $chemin) {
            if (is_file($chemin)) {
                return $chemin;
            }
        }

        return null;
    }
}
