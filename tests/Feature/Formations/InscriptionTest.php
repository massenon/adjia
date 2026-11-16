<?php

namespace Tests\Feature\Formations;

use App\Mail\FormationInscriptionMail;
use App\Models\Crm\Client;
use App\Models\Crm\Opportunite;
use App\Models\Crm\Relance;
use App\Models\Formation;
use App\Models\FormationInscription;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Seo\SeoTestCase;

class InscriptionTest extends SeoTestCase
{
    private Formation $formation;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->formation = Formation::create(['titre' => 'Laser test', 'resume' => 'R', 'niveau' => 'initiation', 'prix' => 85000, 'publie' => true]);
    }

    private function donnees(array $s = []): array
    {
        return $s + ['nom' => 'Awa Test', 'telephone' => '+229 01 63 77 00 11', 'email' => 'awa.formation@exemple.test', 'message' => 'Bonjour'];
    }

    private function envoyer(array $s = [])
    {
        return $this->post(route('formations.inscription', $this->formation->slug), $this->donnees($s));
    }

    public function test_inscription_cree_client_opportunite_relance_et_envoie_laccuse()
    {
        $this->envoyer()->assertRedirect(route('formations.show', $this->formation->slug) . '#inscription')
            ->assertSessionHas('formation_inscription');

        $client = Client::where('email', 'awa.formation@exemple.test')->firstOrFail();
        $opp = Opportunite::where('client_id', $client->id)->firstOrFail();
        $this->assertSame('Formation: Laser test', $opp->titre);
        $this->assertSame(85000, (int) $opp->montant);
        $relance = Relance::where('opportunite_id', $opp->id)->firstOrFail();
        $this->assertSame('a_faire', $relance->statut);
        $this->assertTrue($relance->echeance->isFuture());
        $this->assertSame(1, FormationInscription::count());
        Mail::assertQueued(FormationInscriptionMail::class, 1);
    }

    public function test_pas_de_doublon_meme_email_ou_meme_telephone()
    {
        $this->envoyer();
        $this->envoyer();
        $this->assertSame(1, FormationInscription::count());
        $this->assertSame(1, Opportunite::count());
        $this->assertSame(1, Relance::count());
        Mail::assertQueued(FormationInscriptionMail::class, 1);

        // Même téléphone, autre e-mail : le client existant est réutilisé, la formation déjà demandée n'est pas dupliquée.
        $this->envoyer(['email' => 'autre@exemple.test', 'telephone' => '0022901637700 11']);
        $this->assertSame(1, Client::count());
        $this->assertSame(1, Opportunite::count());

        // Autre formation : nouvelle opportunité sur le même client.
        $autre = Formation::create(['titre' => 'CNC test', 'niveau' => 'perfectionnement', 'publie' => true]);
        $this->post(route('formations.inscription', $autre->slug), $this->donnees())->assertSessionHas('formation_inscription');
        $this->assertSame(1, Client::count());
        $this->assertSame(2, Opportunite::count());
    }

    public function test_le_piege_anti_spam_ne_cree_rien()
    {
        $this->envoyer(['website' => 'http://spam.test'])->assertRedirect();

        $this->assertSame(0, FormationInscription::count());
        $this->assertSame(0, Client::count());
        Mail::assertNothingQueued();
    }

    public function test_validation_francaise_des_champs()
    {
        $this->envoyer(['nom' => '', 'email' => 'pas-un-email', 'telephone' => 'abc'])
            ->assertSessionHasErrors(['nom', 'email', 'telephone']);
        $this->assertSame(0, FormationInscription::count());
    }

    public function test_session_dune_autre_formation_refusee_et_session_valide_acceptee()
    {
        $autre = Formation::create(['titre' => 'Autre', 'niveau' => 'initiation', 'publie' => true]);
        $etrangere = $autre->sessions()->create(['date_debut' => now()->addDays(5)->toDateString(), 'statut' => 'ouverte']);
        $this->envoyer(['session_id' => $etrangere->id])->assertSessionHasErrors('session_id');

        $ok = $this->formation->sessions()->create(['date_debut' => now()->addDays(5)->toDateString(), 'statut' => 'ouverte']);
        $this->envoyer(['session_id' => $ok->id])->assertSessionHasNoErrors();
        $this->assertSame($ok->id, FormationInscription::first()->formation_session_id);
    }

    public function test_formation_non_publiee_introuvable()
    {
        $this->formation->update(['publie' => false]);

        $this->envoyer()->assertNotFound();
    }
}
