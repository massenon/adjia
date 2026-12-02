<?php

namespace Tests\Feature\Deploy;

use PHPUnit\Framework\Attributes\DataProvider;

use App\Services\Deploy\Controle;
use App\Services\Deploy\Controles\ConfigurationControles;
use Database\Seeders\LocalPaymentPlatformsSeeder;
use Illuminate\Support\Facades\DB;

class ConfigurationControlesTest extends DeployTestCase
{
    /** Valeurs factices : jamais de vraie clé dans les tests. */
    private const FACTICE = 'valeur-factice-ne-pas-afficher';

    protected function setUp(): void
    {
        parent::setUp();
        (new LocalPaymentPlatformsSeeder())->run();
        DB::table('settings')->insert([
            ['slug' => 'whatsapp', 'value' => '+229 00 00 00 00'],
            ['slug' => 'email', 'value' => 'contact@adjia-exemple.bj'],
        ]);
        DB::table('fact_parametres')->insert([
            ['cle' => 'ifu', 'valeur' => '0000000000000'], ['cle' => 'rccm', 'valeur' => 'RB/ABC/00 A 0000'], ['cle' => 'mentions_legales', 'valeur' => 'Mentions factices'],
        ]);
        DB::table('stock_parametres')->insert(['cle' => 'alerte_destinataire', 'valeur' => 'stock@adjia-exemple.bj']);
        config([
            'services.fedapay' => ['public_key' => self::FACTICE, 'secret_key' => self::FACTICE, 'webhook_secret' => self::FACTICE, 'environment' => 'live'],
            'services.kkiapay' => ['public_key' => self::FACTICE, 'private_key' => self::FACTICE, 'secret' => self::FACTICE, 'sandbox' => false],
            'mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.adjia-exemple.bj', 'mail.mailers.smtp.username' => 'envoi', 'mail.from.address' => 'ne-pas-repondre@adjia-exemple.bj',
            'chat.anthropic.key' => null,
        ]);
    }

    private function controles(): array
    {
        return (new ConfigurationControles())->controles();
    }

    public function test_une_configuration_complete_ne_produit_aucun_avertissement()
    {
        foreach ($this->controles() as $controle) {
            $this->assertContains($controle->niveau, [Controle::OK, Controle::INFO], $controle->libelle . ' : ' . $controle->detail);
        }
    }

    public static function donneesDefaillantes(): array
    {
        return [
            'FedaPay absente' => ['Passerelle FedaPay', function () { config(['services.fedapay.public_key' => null, 'services.fedapay.secret_key' => '', 'services.fedapay.webhook_secret' => null]); }, Controle::AVERTISSEMENT],
            'FedaPay partielle' => ['Passerelle FedaPay', function () { config(['services.fedapay.webhook_secret' => null]); }, Controle::AVERTISSEMENT],
            'FedaPay sandbox' => ['FedaPay en mode réel', function () { config(['services.fedapay.environment' => 'sandbox']); }, Controle::AVERTISSEMENT],
            'KKiaPay absente' => ['Passerelle KKiaPay', function () { config(['services.kkiapay.public_key' => null, 'services.kkiapay.private_key' => null, 'services.kkiapay.secret' => null]); }, Controle::AVERTISSEMENT],
            'KKiaPay sandbox' => ['KKiaPay en mode réel', function () { config(['services.kkiapay.sandbox' => true]); }, Controle::AVERTISSEMENT],
            'WhatsApp sans numéro' => ['Commande par WhatsApp', function () { DB::table('settings')->where('slug', 'whatsapp')->delete(); }, Controle::AVERTISSEMENT],
            'WhatsApp inactif' => ['Commande par WhatsApp', function () { DB::table('payment_platforms')->where('slug', 'whatsapp')->update(['status' => 0]); }, Controle::AVERTISSEMENT],
            'aucun moyen de paiement' => ['Au moins un moyen de paiement actif', function () { DB::table('payment_platforms')->update(['status' => 0]); }, Controle::BLOQUANT],
            'courrier en log' => ['Courrier sortant', function () { config(['mail.default' => 'log']); }, Controle::AVERTISSEMENT],
            'SMTP d\'exemple' => ['Courrier sortant', function () { config(['mail.mailers.smtp.host' => 'mailhog']); }, Controle::AVERTISSEMENT],
            'SMTP sans identifiant' => ['Courrier sortant', function () { config(['mail.mailers.smtp.username' => '']); }, Controle::AVERTISSEMENT],
            'expéditeur invalide' => ['Adresse d\'expédition', function () { config(['mail.from.address' => 'asfd']); }, Controle::AVERTISSEMENT],
            'expéditeur d\'exemple' => ['Adresse d\'expédition', function () { config(['mail.from.address' => 'hello@example.com']); }, Controle::AVERTISSEMENT],
            'e-mail du site' => ['E-mail de contact du site', function () { DB::table('settings')->where('slug', 'email')->update(['value' => 'pas-un-email']); }, Controle::AVERTISSEMENT],
            'IFU' => ['Facturation : IFU', function () { DB::table('fact_parametres')->where('cle', 'ifu')->update(['valeur' => '']); }, Controle::AVERTISSEMENT],
            'RCCM' => ['Facturation : RCCM', function () { DB::table('fact_parametres')->where('cle', 'rccm')->delete(); }, Controle::AVERTISSEMENT],
            'mentions légales' => ['Facturation : Mentions légales', function () { DB::table('fact_parametres')->where('cle', 'mentions_legales')->update(['valeur' => ' ']); }, Controle::AVERTISSEMENT],
            'alertes de stock' => ['Destinataire des alertes de stock', function () { DB::table('stock_parametres')->where('cle', 'alerte_destinataire')->update(['valeur' => '']); }, Controle::AVERTISSEMENT],
        ];
    }

    #[DataProvider('donneesDefaillantes')]
    public function test_chaque_configuration_defaillante_est_signalee(string $libelle, \Closure $casser, string $niveau)
    {
        $casser();

        $this->assertSame($niveau, $this->niveau($this->controles(), $libelle));
    }

    public function test_la_cle_ia_est_une_information_jamais_un_blocage()
    {
        $this->assertSame(Controle::INFO, $this->niveau($this->controles(), 'Assistant de chat'));
        config(['chat.anthropic.key' => self::FACTICE]);
        $controles = $this->controles();

        $this->assertSame(Controle::INFO, $this->niveau($controles, 'Assistant de chat'));
        $this->assertStringContainsString('présente', $this->detail($controles, 'Assistant de chat'));
    }

    public function test_aucune_valeur_secrete_n_apparait_dans_les_resultats()
    {
        config(['services.fedapay.webhook_secret' => null, 'mail.mailers.smtp.host' => 'mailhog']);
        $texte = json_encode(array_map(function ($c) {
            return $c->toArray();
        }, $this->controles()));

        $this->assertStringNotContainsString(self::FACTICE, $texte);
    }
}
