<?php

namespace Tests\Feature\Quote;

use App\Mail\DevisAccuseMail;
use App\Models\Crm\Client;
use App\Models\Crm\Opportunite;
use App\Models\Crm\Relance;
use App\Models\DevisDemande;
use App\Models\Front\Contactus;
use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Seo\SeoTestCase;

class QuoteTest extends SeoTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');
        Setting::updateOrCreate(['slug' => 'whatsapp'], ['value' => '+229 01 63 77 87 79']);
        RateLimiter::clear('devis');
    }

    private function donnees(array $s = []): array
    {
        return $s + [
            'nom' => 'Awa Devis', 'telephone' => '+229 01 63 77 00 22', 'email' => 'awa.devis@exemple.test',
            'service' => 'decoupe-laser-co2', 'dimensions' => '2 m x 1 m', 'message' => 'Lettres en acrylique', 'consentement' => '1',
        ];
    }

    private function envoyer(array $s = [])
    {
        return $this->postJson(route('devis.store'), $this->donnees($s));
    }

    public function test_demande_valide_cree_client_opportunite_relance_contact_et_accuse()
    {
        $reponse = $this->envoyer()->assertOk()->assertJsonStructure(['message', 'whatsapp_url']);
        $this->assertStringStartsWith('https://wa.me/2290163778779?text=', $reponse->json('whatsapp_url'));
        $this->assertStringContainsString(rawurlencode('découpe au laser CO2'), $reponse->json('whatsapp_url'));

        $client = Client::where('email', 'awa.devis@exemple.test')->firstOrFail();
        $opp = Opportunite::where('client_id', $client->id)->firstOrFail();
        $this->assertSame('Devis: Service de découpe au laser CO2', $opp->titre);
        $this->assertSame('nouveau', $opp->etape);
        $this->assertSame(0, (int) $opp->montant);
        $relance = Relance::where('opportunite_id', $opp->id)->firstOrFail();
        $this->assertSame('a_faire', $relance->statut);
        $this->assertTrue($relance->echeance->isFuture());
        $this->assertSame(1, Contactus::where('Email', 'awa.devis@exemple.test')->count());
        $this->assertSame(1, DevisDemande::count());
        Mail::assertQueued(DevisAccuseMail::class, 1);
    }

    public function test_sans_email_aucun_accuse_et_idempotence_sur_le_telephone()
    {
        $this->envoyer(['email' => ''])->assertOk();
        $this->envoyer(['email' => ''])->assertOk();

        Mail::assertNothingQueued();
        $this->assertSame(1, Client::count());
        $this->assertSame(1, Opportunite::count());
        $this->assertSame(1, Relance::count());
        $this->assertSame(2, DevisDemande::count());
    }

    public function test_validation_renvoie_422_json()
    {
        $this->envoyer(['nom' => '', 'telephone' => 'abc', 'service' => 'inconnu', 'consentement' => null, 'email' => 'pas-un-email'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nom', 'telephone', 'service', 'consentement', 'email']);
        $this->assertSame(0, DevisDemande::count());
    }

    public function test_honeypot_repond_200_sans_rien_enregistrer()
    {
        $this->envoyer(['website' => 'http://spam.test'])->assertOk()->assertJsonMissing(['whatsapp_url']);
        $this->assertSame(0, Client::count());
        $this->assertSame(0, DevisDemande::count());
        Mail::assertNothingQueued();
    }

    public function test_fichier_refuse_si_le_type_reel_n_est_pas_autorise()
    {
        // Un exécutable déguisé en PNG : extension annoncée correcte, contenu non.
        $faux = UploadedFile::fake()->createWithContent('logo.png', "<?php echo 'x';");
        $this->post(route('devis.store'), $this->donnees(['fichier' => $faux]), ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors(['fichier']);

        $svgPiege = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->post(route('devis.store'), $this->donnees(['fichier' => $svgPiege]), ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors(['fichier']);

        $this->assertSame(0, DevisDemande::count());
        $this->assertSame([], Storage::disk('local')->allFiles('devis'));
    }

    public function test_fichier_trop_gros_refuse()
    {
        $gros = UploadedFile::fake()->create('visuel.pdf', 6000, 'application/pdf');
        $this->post(route('devis.store'), $this->donnees(['fichier' => $gros]), ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors(['fichier']);
    }

    public function test_fichier_valide_stocke_hors_public_avec_nom_aleatoire()
    {
        $png = UploadedFile::fake()->image('mon logo.png', 40, 40);
        $this->post(route('devis.store'), $this->donnees(['fichier' => $png]), ['Accept' => 'application/json'])->assertOk();

        $demande = DevisDemande::firstOrFail();
        $this->assertMatchesRegularExpression('#^devis/[A-Za-z0-9]{40}\.png$#', $demande->fichier_chemin);
        Storage::disk('local')->assertExists($demande->fichier_chemin);
        $this->assertSame('image/png', $demande->fichier_mime);
        $this->assertStringContainsString('Pièce jointe', Contactus::firstOrFail()->Message);
    }

    public function test_limitation_de_debit()
    {
        for ($i = 0; $i < 6; $i++) {
            $this->envoyer(['telephone' => '+229 01 63 77 10 0' . $i])->assertOk();
        }
        $this->envoyer()->assertStatus(429);
    }

    public function test_la_modale_est_presente_une_seule_fois_avec_honeypot_et_jeton_csrf()
    {
        $html = $this->get(route('services'))->assertOk()->getContent();
        $this->assertStringContainsString('id="quoteModal"', $html);
        $this->assertStringContainsString('aria-labelledby="quote-title"', $html);
        $this->assertSame(1, substr_count($html, 'id="quoteModal"'));
        $this->assertStringContainsString('name="website"', $html);
        $this->assertStringContainsString('name="_token"', $html);
    }
}
