<?php

namespace Tests\Feature\Deploy;

use PHPUnit\Framework\Attributes\DataProvider;

use App\Services\Deploy\Controle;
use App\Services\Deploy\Controles\SecuriteControles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

class SecuriteControlesTest extends DeployTestCase
{
    private const MOT_DE_PASSE_ROBUSTE = 'Un-Mot-De-Passe-Long-Et-Unique-2026!';

    private $chemins;

    protected function setUp(): void
    {
        parent::setUp();
        $this->chemins = $this->fauxServeur();
    }

    private function controles(): array
    {
        return (new SecuriteControles($this->chemins))->controles();
    }

    private function utilisateur(string $nom, string $email, string $motDePasse, int $admin = 0, string $table = 'users'): int
    {
        $ligne = ['name' => $nom, 'email' => $email, 'password' => Hash::make($motDePasse)];

        return DB::table($table)->insertGetId($table === 'users' ? $ligne + ['is_admin' => $admin] : $ligne);
    }

    public function test_un_etat_sain_est_ok()
    {
        $this->utilisateur('Gérant', 'gerant@adjia-exemple.bj', self::MOT_DE_PASSE_ROBUSTE, 1);

        foreach ($this->controles() as $controle) {
            $this->assertContains($controle->niveau, [Controle::OK, Controle::INFO], $controle->libelle . ' : ' . $controle->detail);
        }
    }

    public function test_les_comptes_clients_de_demonstration_sont_signales_par_identifiant_interne()
    {
        $a = $this->utilisateur('William Smith', 'quelconque@adjia-exemple.bj', self::MOT_DE_PASSE_ROBUSTE);
        $b = $this->utilisateur('Autre', 'user3@gmail.com', self::MOT_DE_PASSE_ROBUSTE);
        $this->utilisateur('Roger Rover', 'roger@adjia-exemple.bj', self::MOT_DE_PASSE_ROBUSTE);
        $reel = $this->utilisateur('Cliente', 'cliente@adjia-exemple.bj', self::MOT_DE_PASSE_ROBUSTE);
        $controles = $this->controles();

        $this->assertSame(Controle::AVERTISSEMENT, $this->niveau($controles, 'Comptes clients de démonstration'));
        $detail = $this->detail($controles, 'Comptes clients de démonstration');
        $this->assertStringContainsString('3 compte(s)', $detail);
        $this->assertStringContainsString((string) $a, $detail);
        $this->assertStringContainsString((string) $b, $detail);
        $this->assertStringNotContainsString('user3@gmail.com', $detail);
        $this->assertStringNotContainsString('William', $detail);
        $this->assertSame(Controle::OK, $this->niveau($controles, 'Compte administrateur de démonstration'));
        $this->assertNotSame('', (string) $reel);
    }

    public function test_un_administrateur_de_demonstration_est_bloquant()
    {
        $this->utilisateur('John Doe', 'admin@gmail.com', self::MOT_DE_PASSE_ROBUSTE, 1);
        $this->utilisateur('Super Admin', 'superadmin@gmail.com', self::MOT_DE_PASSE_ROBUSTE, 0, 'admins');
        $controles = $this->controles();

        $this->assertSame(Controle::BLOQUANT, $this->niveau($controles, 'Compte administrateur de démonstration'));
        $this->assertStringContainsString('2 compte(s)', $this->detail($controles, 'Compte administrateur de démonstration'));
    }

    public static function donneesMotsDePasseFaibles(): array
    {
        return [['password'], ['123456'], ['admin'], ['12345678'], ['qwerty']];
    }

    #[DataProvider('donneesMotsDePasseFaibles')]
    public function test_un_mot_de_passe_courant_est_bloquant_et_jamais_affiche(string $faible)
    {
        $id = $this->utilisateur('Gérant', 'gerant@adjia-exemple.bj', $faible, 1);
        $this->utilisateur('Gérante', 'gerante@adjia-exemple.bj', self::MOT_DE_PASSE_ROBUSTE, 1);
        $this->utilisateur('Client', 'client@adjia-exemple.bj', $faible, 0);
        $controles = $this->controles();

        $this->assertSame(Controle::BLOQUANT, $this->niveau($controles, 'Mots de passe administrateur'));
        $detail = $this->detail($controles, 'Mots de passe administrateur');
        $this->assertStringContainsString('1 compte(s)', $detail);
        $this->assertStringContainsString((string) $id, $detail);
        // Le détail est une phrase fixe plus l'identifiant interne : le mot de passe n'y figure pas.
        $this->assertSame('1 compte(s) administrateur avec un mot de passe courant (identifiants internes : ' . $id . ') : le changer immédiatement.', $detail);
        $this->assertStringNotContainsString('gerant@', $detail);
    }

    public function test_un_mot_de_passe_faible_dans_la_table_admins_est_detecte()
    {
        $id = $this->utilisateur('Admin du thème', 'quelqu-un@adjia-exemple.bj', 'password', 0, 'admins');

        $this->assertStringContainsString('admins:' . $id, $this->detail($this->controles(), 'Mots de passe administrateur'));
    }

    public function test_un_hash_inconnu_ne_plante_pas()
    {
        DB::table('users')->insert(['name' => 'Social', 'email' => 'social@adjia-exemple.bj', 'password' => 'pas-un-hash', 'is_admin' => 1]);

        $this->assertSame(Controle::OK, $this->niveau($this->controles(), 'Mots de passe administrateur'));
    }

    public static function donneesSecretsEnvExemple(): array
    {
        return [
            'Stripe live' => ['STRIPE_KEY=' . 'sk_' . 'live_' . 'abcdefghijklmnopqrstuvwx'],
            'Stripe test' => ['STRIPE_SECRET=' . 'sk_' . 'test_' . 'abcdefghijklmnopqrstuvwx'],
            'Stripe publique' => ['STRIPE_PUB=' . 'pk_' . 'live_' . 'abcdefghijklmnopqrstuvwx'],
            'AWS' => ['AWS_ACCESS_KEY_ID=' . 'AKIA' . 'ABCDEFGHIJKLMNOP'],
            'Google' => ['GOOGLE_CLIENT_SECRET=' . 'GOCSPX' . '-abcdefghijklmnopqrstuvwx'],
            'PayPal' => ['PAYPAL_CLIENT_SECRET=' . 'E' . str_repeat('aB3_', 20)],
            'APP_KEY' => ['APP_KEY=base64:abcdefghijklmnopqrstuvwxyz0123456789ABCDEFG='],
            'valeur longue' => ['SOME_API_KEY=' . str_repeat('x7Q', 10)],
        ];
    }

    #[DataProvider('donneesSecretsEnvExemple')]
    public function test_un_secret_dans_env_example_est_bloquant_et_jamais_affiche(string $ligne)
    {
        File::append($this->racine . '/.env.example', $ligne . "\n");
        $controles = $this->controles();

        $this->assertSame(Controle::BLOQUANT, $this->niveau($controles, '.env.example'));
        $valeur = substr($ligne, strpos($ligne, '=') + 1);
        $this->assertStringNotContainsString($valeur, $this->detail($controles, '.env.example'));
    }

    public function test_les_cles_vides_et_les_references_sont_acceptees_dans_env_example()
    {
        File::append($this->racine . '/.env.example', "MAIL_FROM_NAME=\"\${APP_NAME}\"\nSTRIPE_KEY=\nFEDAPAY_ENV=sandbox\nPAYPAL_SANDBOX=\"0\"\n");

        $this->assertSame(Controle::OK, $this->niveau($this->controles(), '.env.example'));
    }

    public function test_le_vrai_env_example_du_depot_ne_contient_aucun_secret()
    {
        $controles = (new SecuriteControles(new \App\Services\Deploy\Chemins(base_path(), $this->fauxServeur()->public)))->controles();

        $this->assertSame(Controle::OK, $this->niveau($controles, '.env.example'));
    }

    public static function donneesFichiersExposes(): array
    {
        return [['.env'], ['.env.production'], ['base.sql'], ['sauvegarde.sql.gz'], ['phpinfo.php'], ['db_dump.txt'], ['backup-2026.zip'], ['index.php.bak'], ['.git']];
    }

    #[DataProvider('donneesFichiersExposes')]
    public function test_un_fichier_sensible_dans_public_est_bloquant(string $nom)
    {
        File::ensureDirectoryExists($this->racine . '/public/sous-dossier');
        $nom === '.git' ? File::ensureDirectoryExists($this->racine . '/public/sous-dossier/.git') : File::put($this->racine . '/public/sous-dossier/' . $nom, 'x');
        $controles = $this->controles();

        $this->assertSame(Controle::BLOQUANT, $this->niveau($controles, 'Aucun fichier sensible'));
        $this->assertStringContainsString('sous-dossier/' . $nom, $this->detail($controles, 'Aucun fichier sensible'));
    }

    public function test_les_fichiers_ordinaires_de_public_ne_declenchent_rien()
    {
        File::put($this->racine . '/public/.gitignore', '*');
        File::put($this->racine . '/public/robots.txt', 'x');
        File::put($this->racine . '/public/storage/image.jpg', 'x');

        $this->assertSame(Controle::OK, $this->niveau($this->controles(), 'Aucun fichier sensible'));
    }

    public function test_les_entetes_de_securite_absents_sont_signales()
    {
        File::put($this->racine . '/public/.htaccess', "Header always set X-Content-Type-Options \"nosniff\"\n# Header always set Strict-Transport-Security \"max-age=1\"\n");
        $controles = $this->controles();

        $this->assertSame(Controle::OK, $this->niveau($controles, 'En-tête X-Content-Type-Options'));
        $this->assertSame(Controle::AVERTISSEMENT, $this->niveau($controles, 'En-tête X-Frame-Options'));
        $this->assertSame(Controle::AVERTISSEMENT, $this->niveau($controles, 'En-tête Referrer-Policy'));
        $this->assertSame(Controle::INFO, $this->niveau($controles, 'En-tête Strict-Transport-Security'));

        File::append($this->racine . '/public/.htaccess', "Header always set Strict-Transport-Security \"max-age=31536000\"\n");
        $this->assertSame(Controle::OK, $this->niveau($this->controles(), 'En-tête Strict-Transport-Security'));
    }

    public function test_sans_htaccess_le_controle_est_une_information()
    {
        File::delete($this->racine . '/public/.htaccess');
        $controles = $this->controles();

        $this->assertSame(Controle::INFO, $this->niveau($controles, 'En-têtes de sécurité'));
    }

    public function test_le_htaccess_du_depot_porte_les_en_tetes_attendus()
    {
        $controles = (new SecuriteControles(new \App\Services\Deploy\Chemins(base_path(), public_path())))->controles();

        foreach (['X-Content-Type-Options', 'X-Frame-Options', 'Referrer-Policy'] as $entete) {
            $this->assertSame(Controle::OK, $this->niveau($controles, 'En-tête ' . $entete), $entete);
        }
    }
}
