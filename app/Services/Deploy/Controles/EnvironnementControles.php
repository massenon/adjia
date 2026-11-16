<?php

namespace App\Services\Deploy\Controles;

use App\Services\Deploy\Chemins;
use App\Services\Deploy\Controle;

/** Environnement d'exécution : .env, PHP, extensions, dossiers inscriptibles, caches Laravel. */
class EnvironnementControles extends Verification
{
    /** PHP minimal exigé par les dépendances verrouillées (composer.lock). */
    public const PHP_MINIMUM = '8.2.0';

    public const EXTENSIONS = ['bcmath', 'gd', 'mbstring', 'pdo_mysql', 'zip', 'intl', 'openssl', 'curl', 'fileinfo', 'xml', 'exif'];

    /** @var string[] */
    private $extensions;

    /** @var string */
    private $versionPhp;

    public function __construct(?Chemins $chemins = null, ?array $extensions = null, ?string $versionPhp = null)
    {
        parent::__construct($chemins);
        $this->extensions = $extensions ?? self::EXTENSIONS;
        $this->versionPhp = $versionPhp ?? PHP_VERSION;
    }

    protected function groupe(): string
    {
        return 'Environnement';
    }

    public function controles(): array
    {
        $url = (string) config('app.url');
        $https = strncasecmp($url, 'https://', 8) === 0;
        $hote = (string) parse_url($url, PHP_URL_HOST);
        $local = $hote === '' || in_array($hote, ['localhost', '127.0.0.1', '::1'], true) || substr($hote, -6) === '.local' || substr($hote, -5) === '.test';

        $resultats = [
            $this->selon(config('app.env') === 'production', Controle::BLOQUANT, 'APP_ENV = production', '', 'APP_ENV vaut « ' . config('app.env') . ' » : mettre production dans .env.'),
            $this->selon(config('app.debug') === false, Controle::BLOQUANT, 'APP_DEBUG = false', '', 'Le mode débogage affiche des informations sensibles : mettre APP_DEBUG=false.'),
            $this->selon($https && ! $local, Controle::BLOQUANT, 'APP_URL en https avec le vrai domaine', '', $https ? 'APP_URL pointe vers une adresse locale.' : 'APP_URL doit commencer par https:// (la caisse hors ligne et les cookies sécurisés l\'exigent).'),
            $this->selon(trim((string) config('app.key')) !== '', Controle::BLOQUANT, 'APP_KEY défini', '', 'Aucune clé d\'application : php artisan key:generate (une seule fois, puis la conserver).'),
            $this->selon(config('app.demo') === false, Controle::BLOQUANT, 'Mode démonstration désactivé (APP_DEMO)', '', 'APP_DEMO est actif : il bloque les enregistrements publics. Le retirer ou mettre false.'),
            $this->selon(version_compare($this->versionPhp, self::PHP_MINIMUM, '>='), Controle::BLOQUANT, 'Version de PHP', 'PHP ' . $this->versionPhp, 'PHP ' . $this->versionPhp . ' est trop ancien : version ' . self::PHP_MINIMUM . ' ou plus requise.'),
        ];

        $manquantes = array_values(array_filter($this->extensions, function ($extension) {
            return ! extension_loaded($extension);
        }));
        $resultats[] = $this->selon($manquantes === [], Controle::BLOQUANT, 'Extensions PHP requises', implode(', ', $this->extensions), 'Extensions manquantes : ' . implode(', ', $manquantes) . '.');

        foreach ($this->dossiersInscriptibles() as $dossier => $chemin) {
            $resultats[] = $this->selon(is_dir($chemin) && is_writable($chemin), Controle::BLOQUANT, 'Dossier inscriptible : ' . $dossier, '', 'Dossier absent ou non inscriptible (chmod -R 775 et bon propriétaire).');
        }

        $s = DIRECTORY_SEPARATOR;
        $resultats[] = $this->selon(is_file($this->chemins->storage . $s . 'installed'), Controle::BLOQUANT, 'Installeur web verrouillé (storage/installed)', '', "Fichier absent : la page d'accueil renvoie vers /install et l'installeur reste ouvert. Créer le fichier : touch storage/installed.");
        $lien = $this->chemins->public . $s . 'storage';
        $resultats[] = $this->selon(is_link($lien) || is_dir($lien), Controle::AVERTISSEMENT, 'Lien public/storage', '', 'Lien absent : php artisan storage:link.');
        $resultats[] = $this->selon(is_file($this->chemins->bootstrapCache . $s . 'config.php'), Controle::AVERTISSEMENT, 'Cache de configuration actif', '', 'php artisan config:cache (accélère chaque requête).');
        $resultats[] = $this->selon(glob($this->chemins->bootstrapCache . $s . 'routes-*.php') !== [], Controle::AVERTISSEMENT, 'Cache des routes actif', '', 'php artisan route:cache.');
        $resultats[] = $this->selon(glob($this->chemins->storage . $s . 'framework' . $s . 'views' . $s . '*.php') !== [], Controle::AVERTISSEMENT, 'Cache des vues actif', '', 'php artisan view:cache.');
        $resultats[] = $this->selon(config('session.secure') === true, Controle::AVERTISSEMENT, 'Cookies de session sécurisés', '', 'Ajouter SESSION_SECURE_COOKIE=true dans .env (une fois HTTPS actif).');

        return $resultats;
    }

    /** @return array<string, string> */
    private function dossiersInscriptibles(): array
    {
        $s = DIRECTORY_SEPARATOR;

        return [
            'storage' => $this->chemins->storage,
            'storage/framework' => $this->chemins->storage . $s . 'framework',
            'storage/framework/views' => $this->chemins->storage . $s . 'framework' . $s . 'views',
            'storage/logs' => $this->chemins->storage . $s . 'logs',
            'bootstrap/cache' => $this->chemins->bootstrapCache,
        ];
    }
}
