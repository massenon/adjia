<?php

namespace App\Services\Deploy\Controles;

use App\Services\Deploy\Controle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Comptes de démonstration, mots de passe faibles, secrets versionnés, fichiers exposés et en-têtes HTTP. Aucun secret n'est jamais affiché. */
class SecuriteControles extends Verification
{
    /** Adresses des comptes de démonstration livrés avec le thème (user1 à user4, admin et superadmin chez gmail.com). */
    public const EMAILS_DEMO = '/^(user[1-4]|admin|superadmin)@gmail\.com$/i';

    public const NOMS_DEMO = ['William Smith', 'Roger Rover', 'John Doe'];

    /** Mots de passe courants testés sur les comptes administrateurs (jamais affichés, jamais enregistrés). */
    public const MOTS_DE_PASSE_FAIBLES = ['password', '123456', 'admin', '12345678', 'qwerty', '123456789', 'admin123', 'password1', '111111', '000000', 'azerty', 'motdepasse', '1234', 'abc123', 'adjia', 'adjia2024'];

    /** Motifs de clés secrètes connues (jamais d'exemple réel dans un fichier versionné). */
    private const MOTIFS_SECRETS = [
        'clé Stripe' => '/\b[sr]k_(live|test)_[A-Za-z0-9]{8,}|\bpk_(live|test)_[A-Za-z0-9]{8,}/',
        'clé AWS' => '/\bAKIA[0-9A-Z]{12,}/',
        'secret Google' => '/\bGOCSPX-[A-Za-z0-9_-]{10,}/',
        'secret PayPal' => '/\bE[A-Za-z0-9_-]{50,}/',
    ];

    public const MOTIFS_FICHIERS_SENSIBLES = [
        '/^\.env/i', '/\.sql(\.gz|\.zip)?$/i', '/^\.git$/i', '/dump/i', '/backup/i', '/\.bak$/i', '/phpinfo/i',
    ];

    protected function groupe(): string
    {
        return 'Sécurité';
    }

    public function controles(): array
    {
        return array_merge(
            $this->comptes(),
            [$this->envExemple(), $this->fichiersExposes()],
            $this->entetes()
        );
    }

    /** @return Controle[] */
    private function comptes(): array
    {
        if (! $this->table('users')) {
            return [$this->avertir('Comptes de démonstration', 'Table des utilisateurs absente.')];
        }

        $demo = [];
        $demoAdmin = [];
        $faibles = [];
        // Table users (is_admin = 1 : accès à l'administration) et table admins (garde « admin » du thème, tous administrateurs).
        $sources = [['users', ''], ['admins', 'admins:']];
        foreach ($sources as [$table, $prefixe]) {
            if (! $this->table($table)) {
                continue;
            }
            $colonnes = $table === 'users' ? ['id', 'name', 'email', 'is_admin', 'password'] : ['id', 'name', 'email', 'password'];
            foreach (DB::table($table)->get($colonnes) as $u) {
                $admin = $table === 'admins' || (int) $u->is_admin === 1;
                $id = $prefixe . $u->id;
                if (preg_match(self::EMAILS_DEMO, (string) $u->email) === 1 || in_array($u->name, self::NOMS_DEMO, true)) {
                    $demo[] = $id;
                    if ($admin) {
                        $demoAdmin[] = $id;
                    }
                }
                if ($admin && $this->motDePasseFaible((string) $u->password)) {
                    $faibles[] = $id;
                }
            }
        }

        $horsAdmin = array_values(array_diff($demo, $demoAdmin));

        return [
            $this->selon($demoAdmin === [], Controle::BLOQUANT, 'Compte administrateur de démonstration', '', count($demoAdmin) . ' compte(s) administrateur de démonstration (identifiants internes : ' . $this->liste($demoAdmin) . ') : changer l\'identifiant et le mot de passe, ou supprimer.'),
            $this->selon($horsAdmin === [], Controle::AVERTISSEMENT, 'Comptes clients de démonstration', '', count($horsAdmin) . ' compte(s) de démonstration (identifiants internes : ' . $this->liste($horsAdmin) . ') : les supprimer ou les neutraliser.'),
            $this->selon($faibles === [], Controle::BLOQUANT, 'Mots de passe administrateur robustes', '', count($faibles) . ' compte(s) administrateur avec un mot de passe courant (identifiants internes : ' . $this->liste($faibles) . ') : le changer immédiatement.'),
        ];
    }

    private function motDePasseFaible(string $hash): bool
    {
        if ($hash === '') {
            return false;
        }
        foreach (self::MOTS_DE_PASSE_FAIBLES as $candidat) {
            try {
                if (Hash::check($candidat, $hash)) {
                    return true;
                }
            } catch (\Throwable $e) {
                return false; // algorithme de hachage inconnu : on ne peut pas conclure
            }
        }

        return false;
    }

    /** .env.example ne doit contenir aucune valeur secrète (seulement des clés vides ou des exemples évidents). */
    private function envExemple(): Controle
    {
        $fichier = $this->chemins->base . DIRECTORY_SEPARATOR . '.env.example';
        if (! is_file($fichier)) {
            return $this->info('.env.example sans secret', 'Fichier absent.');
        }

        $contenu = (string) file_get_contents($fichier);
        $trouves = [];
        foreach (self::MOTIFS_SECRETS as $nature => $motif) {
            if (preg_match($motif, $contenu)) {
                $trouves[] = $nature;
            }
        }
        foreach (preg_split('/\R/', $contenu) as $ligne) {
            if (preg_match('/^\s*APP_KEY\s*=\s*["\']?[^"\'\s#]+/', $ligne)) {
                $trouves[] = 'APP_KEY non vide';
            } elseif (preg_match('/^\s*([A-Z0-9_]*(?:SECRET|PASSWORD|TOKEN|PRIVATE_KEY|API_KEY))\s*=\s*["\']?(?!\$\{)([^"\'\s#]{20,})/', $ligne, $m)) {
                $trouves[] = 'valeur longue pour ' . $m[1];
            }
        }
        $trouves = array_values(array_unique($trouves));

        return $this->selon($trouves === [], Controle::BLOQUANT, '.env.example sans valeur secrète', '', 'Valeur(s) suspecte(s) : ' . implode(', ', $trouves) . '. La retirer et révoquer la clé concernée.');
    }

    private function fichiersExposes(): Controle
    {
        $public = $this->chemins->public;
        if (! is_dir($public)) {
            return $this->avertir('Fichiers sensibles dans public/', 'Dossier public introuvable.');
        }

        $exposes = [];
        $iterateur = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($public, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST,
            \RecursiveIteratorIterator::CATCH_GET_CHILD
        );
        foreach ($iterateur as $element) {
            foreach (self::MOTIFS_FICHIERS_SENSIBLES as $motif) {
                if (preg_match($motif, $element->getFilename())) {
                    $exposes[] = ltrim(str_replace('\\', '/', substr($element->getPathname(), strlen($public))), '/');
                    break;
                }
            }
        }

        return $this->selon($exposes === [], Controle::BLOQUANT, 'Aucun fichier sensible dans public/', '', count($exposes) . ' fichier(s) exposé(s) sur Internet : ' . $this->liste($exposes, 6) . ' : les retirer de public/.');
    }

    /** @return Controle[] */
    private function entetes(): array
    {
        $fichier = $this->chemins->public . DIRECTORY_SEPARATOR . '.htaccess';
        if (! is_file($fichier)) {
            return [$this->info('En-têtes de sécurité', 'Pas de .htaccess (Nginx ?) : vérifier X-Content-Type-Options, X-Frame-Options, Referrer-Policy et HSTS dans la configuration du serveur (docs/DEPLOIEMENT.md).')];
        }

        $contenu = (string) file_get_contents($fichier);
        $resultats = [];
        foreach (['X-Content-Type-Options', 'X-Frame-Options', 'Referrer-Policy'] as $entete) {
            $resultats[] = $this->selon(preg_match('/^\s*Header\s+(always\s+)?set\s+' . preg_quote($entete, '/') . '\b/mi', $contenu) === 1, Controle::AVERTISSEMENT, 'En-tête ' . $entete, '', 'Absent de public/.htaccess.');
        }
        $hsts = preg_match('/^\s*Header\s+(always\s+)?set\s+Strict-Transport-Security\b/mi', $contenu) === 1;
        $resultats[] = $hsts
            ? $this->ok('En-tête Strict-Transport-Security (HSTS)')
            : $this->info('En-tête Strict-Transport-Security (HSTS)', 'À activer une fois HTTPS validé (ligne prête à décommenter dans public/.htaccess).');

        return $resultats;
    }
}
