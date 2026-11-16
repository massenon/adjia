<?php

namespace Tests\Feature\Chat;

use App\Models\Chat\ChatConversation;
use App\Models\Chat\ChatKbArticle;
use App\Models\Chat\ChatMessage;
use App\Models\Crm\Client;
use App\Models\Crm\Interaction;
use App\Models\Crm\Relance;
use App\Services\Chat\ChatSettings;
use App\Services\Chat\ToolRouter;
use Illuminate\Support\Facades\RateLimiter;

class ApiPubliqueTest extends ChatTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (['chat-message:', 'chat-suivi-ip:127.0.0.1'] as $cle) {
            RateLimiter::clear($cle);
        }
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
    }

    private function message(string $texte, ?string $cid = null)
    {
        return $this->postJson(route('chat.message'), ['message' => $texte, 'cid' => $cid]);
    }

    public function test_premier_message_cree_une_conversation_signee_et_repond()
    {
        $r = $this->message('Comment payer par whatsapp ?')->assertOk()->assertJsonStructure(['cid', 'message' => ['id', 'role', 'texte', 'boutons', 'cartes']]);

        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}\.[0-9a-f]{40}$/', $r->json('cid'));
        $this->assertStringContainsString('WhatsApp', $r->json('message.texte'));
        $this->assertSame(1, ChatConversation::count());
        $this->assertSame(2, ChatMessage::count());
    }

    public function test_validation_message_vide_ou_trop_long()
    {
        $this->message('')->assertStatus(422);
        $this->message(str_repeat('a', 501))->assertStatus(422);
    }

    public function test_conversation_d_un_autre_visiteur_inaccessible_et_jeton_falsifie_refuse()
    {
        $a = $this->message('Bonjour devis')->json('cid');
        $uuid = explode('.', $a)[0];

        // Mauvaise signature, uuid seul, uuid d'une autre conversation : 404 partout.
        foreach ([$uuid . '.' . str_repeat('0', 40), $uuid, 'n-importe-quoi'] as $faux) {
            $this->postJson(route('chat.historique'), ['cid' => $faux])->assertNotFound();
            $this->postJson(route('chat.effacer'), ['cid' => $faux])->assertNotFound();
            $this->postJson(route('chat.whatsapp'), ['cid' => $faux])->assertNotFound();
        }

        // Un jeton falsifié sur « message » ne rouvre pas la conversation : une nouvelle est créée.
        $r = $this->message('Bonjour', $uuid . '.' . str_repeat('1', 40))->assertOk();
        $this->assertNotSame($uuid, explode('.', $r->json('cid'))[0]);

        // Le message d'une autre conversation ne peut pas être voté.
        $b = $this->message('Autre visiteur')->json('cid');
        $idA = $this->postJson(route('chat.historique'), ['cid' => $a])->json('messages.1.id');
        $this->postJson(route('chat.vote'), ['cid' => $b, 'message' => $idA, 'vote' => 1])->assertNotFound();
    }

    public function test_historique_vote_et_effacement()
    {
        $cid = $this->message('Comment demander un devis ?')->json('cid');
        $historique = $this->postJson(route('chat.historique'), ['cid' => $cid])->assertOk()->json('messages');
        $this->assertCount(2, $historique);
        $assistant = $historique[1];

        $this->postJson(route('chat.vote'), ['cid' => $cid, 'message' => $assistant['id'], 'vote' => 1])->assertOk();
        $article = ChatKbArticle::where('cle', 'devis-demander')->first();
        $this->assertSame(1, $article->votes_utiles);

        // Changer d'avis déplace le vote, sans le doubler.
        $this->postJson(route('chat.vote'), ['cid' => $cid, 'message' => $assistant['id'], 'vote' => -1])->assertOk();
        $article->refresh();
        $this->assertSame([0, 1], [$article->votes_utiles, $article->votes_inutiles]);
        $this->postJson(route('chat.vote'), ['cid' => $cid, 'message' => $assistant['id'], 'vote' => 5])->assertStatus(422);

        $this->postJson(route('chat.effacer'), ['cid' => $cid])->assertOk();
        $this->assertSame(0, ChatConversation::count());
        $this->assertSame(0, ChatMessage::count());
        $this->postJson(route('chat.historique'), ['cid' => $cid])->assertNotFound();
    }

    public function test_limitation_par_conversation()
    {
        $cid = $this->message('Bonjour devis')->json('cid');
        $dernier = null;
        foreach (range(1, 14) as $i) {
            $dernier = $this->message('Comment demander un devis ?', $cid);
        }
        $dernier->assertStatus(429);
    }

    public function test_assistant_desactive_repond_503()
    {
        app(ChatSettings::class)->save(['actif' => '0']);

        $this->message('Bonjour')->assertStatus(503);
    }

    public function test_les_balises_saisies_ne_sont_jamais_interpretees_par_les_reponses()
    {
        $r = $this->message('<script>alert(1)</script> <img src=x onerror=alert(1)> devis')->assertOk();

        $this->assertStringNotContainsString('<script', json_encode($r->json('message')));
        $this->assertStringNotContainsString('onerror', json_encode($r->json('message')));
        $this->assertStringNotContainsString('<', $r->json('message.texte'));
    }

    public function test_les_boutons_de_devis_whatsapp_et_formulaires_sont_proposes()
    {
        $boutons = collect($this->message('Je voudrais commander par whatsapp')->json('message.boutons'));
        $this->assertTrue($boutons->contains(fn ($b) => ($b['url'] ?? '') !== '' && str_starts_with($b['url'], 'https://wa.me/22963778779?text=')));

        $devis = collect($this->message('demander un devis')->json('message.boutons'));
        $this->assertTrue($devis->contains(fn ($b) => $b['type'] === 'devis'));

        $suivi = collect($this->message('suivre commande')->json('message.boutons'));
        $this->assertTrue($suivi->contains(fn ($b) => ($b['action'] ?? '') === 'suivi'));
    }

    public function test_recherche_de_produit_renvoie_une_carte_avec_prix_a_partir_de_et_boutons()
    {
        $produit = \App\Models\Admin\Product::unguarded(fn () => \App\Models\Admin\Product::create([
            'en_Product_Name' => 'Enseigne lumineuse zéphyr', 'fr_Product_Name' => 'Enseigne lumineuse zéphyr', 'en_Product_Slug' => 'enseigne-zephyr', 'fr_Product_Slug' => 'enseigne-zephyr',
            'en_About' => 'a', 'fr_About' => 'Enseigne zéphyr sur mesure', 'Price' => 40000, 'Discount' => 0, 'Discount_Price' => 0, 'price_from' => 1, 'Quantity' => 5, 'Primary_Image' => 'x.jpg',
            'en_Description' => 'd', 'fr_Description' => 'd', 'fr_ShippingReturn' => 's', 'fr_AdditionalInformation' => 'i', 'en_ShippingReturn' => 's', 'en_AdditionalInformation' => 'i', 'Voucher' => 'v', 'Status' => 1,
        ]));
        \Illuminate\Support\Facades\Cache::forget('chat.corpus');
        \App\Models\Currency::updateOrCreate(['currency' => 'XOF'], ['iso' => 'xof', 'symbol' => 'FCFA', 'position' => 'after', 'convert_from_usd' => 1]);
        \App\Models\Setting::updateOrCreate(['slug' => 'default_currency'], ['value' => 'XOF']);

        $cartes = $this->message('enseigne zéphyr')->assertOk()->json('message.cartes');

        $this->assertNotEmpty($cartes);
        $this->assertSame('Enseigne lumineuse zéphyr', $cartes[0]['titre']);
        $this->assertStringStartsWith('Dès', $cartes[0]['prix']);
        $this->assertStringStartsWith('/produit/enseigne-zephyr', $cartes[0]['url']);
        $this->assertStringContainsString('wa.me/22963778779', $cartes[0]['whatsapp']);
        $this->assertSame('Enseigne lumineuse zéphyr', $cartes[0]['devis_produit']);
        $produit->delete();
    }

    public function test_suivi_commande_bon_numero_et_telephone_ou_email()
    {
        $this->commande('CMD-OK-1');
        $cid = $this->message('Bonjour')->json('cid');

        $r = $this->postJson(route('chat.suivi'), ['cid' => $cid, 'numero' => 'CMD-OK-1', 'contact' => '01 66 00 11 22'])->assertOk();
        $texte = $r->json('message.texte');
        $this->assertStringContainsString('CMD-OK-1', $texte);
        $this->assertStringContainsString('En préparation', $texte);
        $this->assertStringContainsString('25 000 FCFA', $texte);
        // Aucune donnée personnelle dans la réponse.
        foreach (['Awa', 'exemple.test', '66 00 11 22', '660011'] as $interdit) {
            $this->assertStringNotContainsString($interdit, $texte);
        }

        $this->postJson(route('chat.suivi'), ['cid' => $cid, 'numero' => 'CMD-OK-1', 'contact' => 'AWA.commande@exemple.test'])->assertOk()
            ->assertJsonPath('message.texte', $texte);
    }

    public function test_suivi_commande_mauvais_contact_et_numero_inconnu_donnent_la_meme_reponse()
    {
        $this->commande('CMD-OK-2');
        $cid = $this->message('Bonjour')->json('cid');

        $mauvaisContact = $this->postJson(route('chat.suivi'), ['cid' => $cid, 'numero' => 'CMD-OK-2', 'contact' => '+229 01 99 99 99 99'])->assertOk()->json('message.texte');
        $inconnu = $this->postJson(route('chat.suivi'), ['cid' => $cid, 'numero' => 'CMD-NEXISTE-PAS', 'contact' => '+229 01 66 00 11 22'])->assertOk()->json('message.texte');
        $sansContact = $this->postJson(route('chat.suivi'), ['cid' => $cid, 'numero' => 'CMD-OK-2', 'contact' => '1234'])->assertOk()->json('message.texte');

        $this->assertSame($mauvaisContact, $inconnu);
        $this->assertSame($mauvaisContact, $sansContact);
        $this->assertStringContainsString('Je ne trouve aucune commande', $inconnu);
        $this->assertStringNotContainsString('CMD-OK-2', $inconnu);
        $this->postJson(route('chat.suivi'), ['cid' => $cid, 'numero' => 'CMD-OK-2'])->assertStatus(422);
    }

    public function test_suivi_commande_limitation_stricte_contre_l_enumeration()
    {
        $this->commande('CMD-OK-3');
        $cid = $this->message('Bonjour')->json('cid');
        $dernier = null;
        foreach (range(1, 7) as $i) {
            $dernier = $this->postJson(route('chat.suivi'), ['cid' => $cid, 'numero' => 'CMD-' . $i, 'contact' => '+229 01 00 00 00 0' . $i]);
        }

        $dernier->assertStatus(429);
        // Même le bon couple est refusé une fois la limite atteinte.
        $this->postJson(route('chat.suivi'), ['cid' => $cid, 'numero' => 'CMD-OK-3', 'contact' => '+229 01 66 00 11 22'])->assertStatus(429);
    }

    public function test_les_commandes_d_un_autre_numero_de_telephone_restent_invisibles()
    {
        $this->commande('CMD-OK-4', ['billing_address' => json_encode(['phone' => '+229 01 55 44 33 22', 'email' => 'autre@exemple.test'])]);
        $this->commande('CMD-OK-5');
        $cid = $this->message('Bonjour')->json('cid');

        $texte = $this->postJson(route('chat.suivi'), ['cid' => $cid, 'numero' => 'CMD-OK-4', 'contact' => '01 66 00 11 22'])->json('message.texte');

        $this->assertStringContainsString('Je ne trouve aucune commande', $texte);
    }

    public function test_demande_de_rappel_cree_client_interaction_et_relance_de_facon_idempotente()
    {
        $cid = $this->message('Je veux parler à quelqu’un pour une enseigne')->json('cid');
        $donnees = ['cid' => $cid, 'nom' => 'Koffi Chat', 'telephone' => '+229 01 70 00 00 01', 'email' => 'koffi.chat@exemple.test', 'consentement' => 1];

        $this->postJson(route('chat.rappel'), $donnees)->assertOk();
        $this->postJson(route('chat.rappel'), $donnees)->assertOk();

        $this->assertSame(1, Client::where('email', 'koffi.chat@exemple.test')->count());
        $client = Client::where('email', 'koffi.chat@exemple.test')->first();
        $this->assertSame(['chat'], $client->etiquettes);
        $this->assertSame(1, Interaction::where('client_id', $client->id)->count());
        $this->assertStringContainsString('enseigne', Interaction::where('client_id', $client->id)->value('resume'));
        $relance = Relance::where('client_id', $client->id)->get();
        $this->assertCount(1, $relance);
        $this->assertSame('whatsapp', $relance[0]->canal);
        $this->assertSame('a_faire', $relance[0]->statut);

        $conversation = ChatConversation::first();
        $this->assertSame('transferee', $conversation->statut);
        $this->assertSame($client->id, $conversation->client_id);
    }

    public function test_demande_de_rappel_validation_consentement_et_honeypot()
    {
        $cid = $this->message('Bonjour')->json('cid');
        $this->postJson(route('chat.rappel'), ['cid' => $cid, 'nom' => 'X Y', 'telephone' => '+229 01 70 00 00 02'])->assertStatus(422)->assertJsonValidationErrors('consentement');
        $this->postJson(route('chat.rappel'), ['cid' => $cid, 'nom' => 'X Y', 'telephone' => 'abc', 'consentement' => 1])->assertStatus(422)->assertJsonValidationErrors('telephone');

        // Honeypot : réponse normale, rien n'est créé.
        $this->postJson(route('chat.rappel'), ['cid' => $cid, 'nom' => 'Robot', 'telephone' => '+229 01 70 00 00 03', 'consentement' => 1, 'website' => 'http://spam'])->assertOk();
        $this->assertSame(0, Client::where('nom', 'Robot')->count());
    }

    public function test_continuer_sur_whatsapp_resume_court_sans_donnee_personnelle_ajoutee()
    {
        $cid = $this->message('Je voudrais un trophée personnalisé')->json('cid');

        $url = $this->postJson(route('chat.whatsapp'), ['cid' => $cid])->assertOk()->json('url');

        $this->assertStringStartsWith('https://wa.me/22963778779?text=', $url);
        $texte = urldecode(substr($url, strlen('https://wa.me/22963778779?text=')));
        $this->assertStringContainsString('trophée', $texte);
        $this->assertLessThan(600, mb_strlen($texte));
        $this->assertSame('transferee', ChatConversation::first()->statut);
    }

    public function test_whatsapp_indisponible_sans_numero()
    {
        \App\Models\Setting::whereIn('slug', ['whatsapp', 'call_us'])->update(['value' => '']);
        $cid = $this->message('Bonjour')->json('cid');

        $this->postJson(route('chat.whatsapp'), ['cid' => $cid])->assertStatus(422);
    }

    public function test_etat_de_devis_uniquement_par_lien_signe_valide()
    {
        $routeur = app(ToolRouter::class);

        $this->assertNull($routeur->lancer('etat_devis', ['url' => 'https://exemple.test/document/' . str_repeat('a', 40) . '?signature=faux'])['devis']);
        $this->assertNull($routeur->lancer('etat_devis', ['url' => ''])['devis']);
        $this->assertNull($routeur->lienDevis('pas de lien ici'));
    }

    public function test_outil_non_liste_refuse()
    {
        $this->expectException(\InvalidArgumentException::class);

        app(ToolRouter::class)->lancer('supprimer_commande', ['id' => 1]);
    }
}
