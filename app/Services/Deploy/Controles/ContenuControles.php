<?php

namespace App\Services\Deploy\Controles;

use App\Services\Deploy\Controle;
use Illuminate\Support\Facades\DB;

/** Fichiers non versionnés (images, vidéos), bundles front et texte des tables éditoriales. */
class ContenuControles extends Verification
{
    public const BUNDLE_CSS = 'frontend/amerce/css/front.min.css';

    public const BUNDLE_JS = 'frontend/amerce/js/front.min.js';

    public const DOSSIER_PRODUITS = 'uploaded_files/product_image';

    protected function groupe(): string
    {
        return 'Contenu et fichiers';
    }

    public function controles(): array
    {
        return array_merge(
            [$this->imagesProduits(), $this->mediasAtelier()],
            $this->bundles(),
            [$this->texteArabe()]
        );
    }

    private function imagesProduits(): Controle
    {
        if (! $this->table('products')) {
            return $this->avertir('Images des produits actifs', 'Table des produits absente.');
        }

        $manquantes = [];
        $colonnes = ['Primary_Image', 'Image2', 'Image3', 'Image4', 'Image5'];
        foreach (DB::table('products')->where('Status', 1)->get(array_merge(['id'], $colonnes)) as $produit) {
            foreach ($colonnes as $colonne) {
                $fichier = trim((string) $produit->{$colonne});
                if ($fichier !== '' && ! is_file($this->fichierPublic(self::DOSSIER_PRODUITS . '/' . $fichier))) {
                    $manquantes[] = $fichier;
                }
            }
        }
        $manquantes = array_values(array_unique($manquantes));

        return $this->selon($manquantes === [], Controle::AVERTISSEMENT, 'Images des produits actifs', 'Toutes présentes dans ' . self::DOSSIER_PRODUITS . '.', count($manquantes) . ' image(s) manquante(s) à téléverser : ' . $this->liste($manquantes, 12) . '.');
    }

    /** Vidéos, affiches et photos d'atelier (config/atelier.php) et fichiers des réalisations publiées. */
    private function mediasAtelier(): Controle
    {
        $attendus = [];
        foreach ((array) config('atelier.photos') as $photo) {
            $attendus[] = $photo['path'];
        }
        foreach ((array) config('atelier.videos') as $video) {
            $attendus[] = $video['src'];
            $attendus[] = $video['poster'];
        }
        if ($this->table('realisations')) {
            foreach (DB::table('realisations')->where('publie', 1)->get(['fichier', 'affiche']) as $realisation) {
                $attendus[] = $realisation->fichier;
                $attendus[] = $realisation->affiche;
            }
        }

        $manquants = array_values(array_unique(array_filter($attendus, function ($fichier) {
            return trim((string) $fichier) !== '' && ! is_file($this->fichierPublic(ltrim($fichier, '/')));
        })));

        return $this->selon($manquants === [], Controle::AVERTISSEMENT, 'Vidéos, affiches et photos d\'atelier', 'Tous les fichiers sont présents.', count($manquants) . ' fichier(s) manquant(s) dans public/ : ' . $this->liste($manquants, 6) . '.');
    }

    /** @return Controle[] */
    private function bundles(): array
    {
        $css = $this->fichierPublic(self::BUNDLE_CSS);
        $js = $this->fichierPublic(self::BUNDLE_JS);
        if (! is_file($css) || ! is_file($js)) {
            return [$this->bloquer('Bundles front.min.css et front.min.js', 'Fichier(s) absent(s) : npm run build:front (ou les envoyer depuis le poste de développement).')];
        }

        $sources = $this->sourcesDesBundles();
        $recent = function (string $bundle, array $fichiers) {
            $dernier = 0;
            foreach ($fichiers as $fichier) {
                if (is_file($fichier)) {
                    $dernier = max($dernier, filemtime($fichier));
                }
            }

            return filemtime($bundle) >= $dernier;
        };

        $perimes = [];
        if (! $recent($css, $sources['css'])) {
            $perimes[] = 'front.min.css';
        }
        if (! $recent($js, $sources['js'])) {
            $perimes[] = 'front.min.js';
        }

        return [$this->selon($perimes === [], Controle::AVERTISSEMENT, 'Bundles front à jour', 'Plus récents que leurs sources.', implode(' et ', $perimes) . ' plus ancien(s) que les sources : relancer npm run build:front (après un clonage Git, les dates des fichiers sont celles du clonage).')];
    }

    /**
     * Sources déclarées dans tools/build-front.js (lues dans le script lui-même pour ne pas dupliquer la liste).
     *
     * @return array{css: string[], js: string[]}
     */
    private function sourcesDesBundles(): array
    {
        $script = $this->chemins->base . DIRECTORY_SEPARATOR . 'tools' . DIRECTORY_SEPARATOR . 'build-front.js';
        $contenu = is_file($script) ? (string) file_get_contents($script) : '';
        $lire = function (string $variable) use ($contenu) {
            if (! preg_match('/const ' . $variable . ' = \[(.*?)\];/s', $contenu, $bloc)) {
                return [];
            }
            preg_match_all('/\'([^\']+)\'/', $bloc[1], $fichiers);

            return array_map(function ($fichier) {
                return $this->fichierPublic('frontend/amerce/' . $fichier);
            }, $fichiers[1]);
        };

        return ['css' => $lire('css'), 'js' => $lire('js')];
    }

    /** Texte arabe résiduel dans les colonnes françaises (fr_*, *_fr) : rapport par table.colonne, sans afficher le contenu. */
    private function texteArabe(): Controle
    {
        if (! $this->baseJoignable()) {
            return $this->avertir('Texte arabe dans les colonnes françaises', 'Base injoignable.');
        }

        $colonnes = DB::select(
            "SELECT table_name AS t, column_name AS c FROM information_schema.columns WHERE table_schema = DATABASE() "
            . "AND (column_name LIKE 'fr\\_%' OR column_name LIKE '%\\_fr') AND data_type IN ('varchar','text','mediumtext','longtext') ORDER BY table_name, column_name"
        );

        $trouves = [];
        foreach ($colonnes as $colonne) {
            $nombre = 0;
            foreach (DB::table($colonne->t)->whereNotNull($colonne->c)->pluck($colonne->c) as $texte) {
                if (preg_match('/\p{Arabic}/u', (string) $texte) === 1) {
                    $nombre++;
                }
            }
            if ($nombre > 0) {
                $trouves[] = $colonne->t . '.' . $colonne->c . ' (' . $nombre . ')';
            }
        }

        return $this->selon($trouves === [], Controle::AVERTISSEMENT, 'Texte arabe dans les colonnes françaises', count($colonnes) . ' colonnes analysées, aucune ligne en arabe.', 'Lignes en arabe : ' . $this->liste($trouves, 10) . ' : php artisan adjia:deployer-donnees (FrenchContentSync) ou correction dans l\'administration.');
    }

    private function fichierPublic(string $relatif): string
    {
        return $this->chemins->public . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relatif);
    }
}
