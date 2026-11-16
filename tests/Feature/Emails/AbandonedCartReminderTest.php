<?php

namespace Tests\Feature\Emails;

use App\Mail\AbandonedCartMail;
use App\Models\AbandonedCart;
use App\Models\Crm\Client;
use App\Models\Crm\Relance;
use App\Services\Emails\AbandonedCartReminder;
use App\Services\Emails\EmailOptOutService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\ShopTestCase;

class AbandonedCartReminderTest extends ShopTestCase
{
    private Carbon $t0;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->t0 = Carbon::parse('2026-11-20 10:00:00');
        Carbon::setTestNow($this->t0);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function cart(array $attributes = []): AbandonedCart
    {
        return AbandonedCart::create($attributes + [
            'token' => bin2hex(random_bytes(20)),
            'name' => 'Awa Dossou',
            'email' => 'awa@example.test',
            'phone' => null,
            'items' => [['product_id' => 1, 'name' => 'Plaque gravée', 'qty' => 2, 'price' => 5000, 'size' => null, 'color' => null, 'image' => null, 'slug' => 'x']],
            'total' => 10000,
            'consent_at' => $this->t0,
            'last_activity_at' => $this->t0,
        ]);
    }

    private function run_at(string $modify): array
    {
        return app(AbandonedCartReminder::class)->run($this->t0->copy()->modify($modify));
    }

    public function test_aucun_email_avant_une_heure_puis_un_seul_a_la_fois()
    {
        $cart = $this->cart();

        $this->run_at('+59 minutes');
        Mail::assertNothingQueued();
        Mail::assertNothingSent();

        $stats = $this->run_at('+61 minutes');
        $this->assertSame(1, $stats['sent']);
        $this->assertSame(1, $cart->fresh()->emails_sent);

        // Relancer la commande immédiatement n'envoie rien de plus (idempotent).
        $this->run_at('+62 minutes');
        $this->run_at('+70 minutes');
        $this->assertSame(1, $cart->fresh()->emails_sent);
    }

    public function test_la_sequence_est_de_trois_emails_a_1_h_24_h_et_72_h_puis_s_arrete()
    {
        $cart = $this->cart();
        $this->run_at('+1 hour');
        $this->run_at('+23 hours');
        $this->assertSame(1, $cart->fresh()->emails_sent);
        $this->run_at('+24 hours');
        $this->assertSame(2, $cart->fresh()->emails_sent);
        $this->run_at('+71 hours');
        $this->assertSame(2, $cart->fresh()->emails_sent);
        $this->run_at('+72 hours');
        $this->assertSame(3, $cart->fresh()->emails_sent);
        $this->run_at('+100 hours');
        $this->run_at('+150 hours');

        $this->assertSame(3, $cart->fresh()->emails_sent);
        foreach ([1, 2, 3] as $step) {
            $this->assertCount(1, Mail::queued(AbandonedCartMail::class, fn ($m) => $m->step === $step), 'étape ' . $step);
        }
        Mail::assertQueued(AbandonedCartMail::class, 3);
    }

    public function test_apres_une_interruption_les_etapes_sont_espacees_d_au_moins_12_heures()
    {
        $cart = $this->cart();

        // La tâche planifiée redémarre après 80 h : une seule étape part, pas trois d'un coup.
        $this->run_at('+80 hours');
        $this->run_at('+80 hours +15 minutes');
        $this->assertSame(1, $cart->fresh()->emails_sent);

        $this->run_at('+93 hours');
        $this->assertSame(2, $cart->fresh()->emails_sent);
    }

    public function test_une_commande_payee_arrete_la_relance_et_annule_la_relance_crm()
    {
        $user = $this->makeUser();
        $order = $this->makeOrder($user, ['Payment_Method' => KKIAPAY]);
        $cart = $this->cart(['user_id' => $user->id, 'order_id' => $order->id, 'phone' => '+229 97 00 11 22']);
        $this->run_at('+2 hours');
        $this->assertNotNull($cart->fresh()->crm_relance_id);

        $order->update(['Payment_Status' => PAYMENT_SUCCESS]);
        // Le paiement clôt déjà le panier (OrderEmailObserver) ; la tâche planifiée ne change rien.
        $this->assertSame(AbandonedCart::STATUS_RECOVERED, $cart->fresh()->status);
        $this->run_at('+30 hours');

        $this->assertSame(AbandonedCart::STATUS_RECOVERED, $cart->fresh()->status);
        $this->assertSame('annule', Relance::find($cart->fresh()->crm_relance_id)->statut);
        $this->assertSame(1, $cart->fresh()->emails_sent);
    }

    public function test_une_autre_commande_payee_du_meme_client_arrete_aussi_la_relance()
    {
        $user = $this->makeUser();
        $cart = $this->cart(['user_id' => $user->id]);
        $this->makeOrder($user, ['Payment_Status' => PAYMENT_SUCCESS, 'created_at' => $this->t0->copy()->addMinutes(20)]);

        $this->run_at('+2 hours');

        $this->assertSame(AbandonedCart::STATUS_RECOVERED, $cart->fresh()->status);
        Mail::assertNothingQueued();
    }

    public function test_la_desinscription_arrete_la_sequence()
    {
        $cart = $this->cart();
        $this->run_at('+2 hours');
        app(EmailOptOutService::class)->optOut('Awa@Example.test');

        $this->run_at('+30 hours');

        $this->assertSame(AbandonedCart::STATUS_UNSUBSCRIBED, $cart->fresh()->status);
        $this->assertSame(1, $cart->fresh()->emails_sent);
        Mail::assertQueued(AbandonedCartMail::class, 1);
    }

    public function test_une_adresse_desinscrite_ne_recoit_rien_meme_pour_un_nouveau_panier()
    {
        app(EmailOptOutService::class)->optOut('awa@example.test');
        $this->cart();

        $this->run_at('+2 hours');

        Mail::assertNothingQueued();
    }

    public function test_un_telephone_cree_une_relance_crm_whatsapp_une_seule_fois()
    {
        $cart = $this->cart(['email' => null, 'phone' => '+229 97 00 11 22']);

        $this->run_at('+30 minutes');
        $this->assertNull($cart->fresh()->crm_relance_id);

        $stats = $this->run_at('+61 minutes');
        $this->run_at('+90 minutes');

        $this->assertSame(1, $stats['crm']);
        $this->assertSame(1, Relance::where('id', $cart->fresh()->crm_relance_id)->count());
        $relance = Relance::find($cart->fresh()->crm_relance_id);
        $this->assertSame('whatsapp', $relance->canal);
        $this->assertSame('a_faire', $relance->statut);
        $this->assertStringContainsString('2 x Plaque gravée', $relance->message);
        $this->assertSame('+22997001122', Client::find($relance->client_id)->telephone);
        // Sans e-mail, aucun message n'est envoyé.
        Mail::assertNothingQueued();
    }

    public function test_un_client_crm_existant_est_reutilise()
    {
        $client = Client::create(['nom' => 'Awa D.', 'telephone' => '+22997001122', 'source' => 'boutique', 'statut' => 'actif']);
        $cart = $this->cart(['phone' => '97001122', 'email' => null]);
        $cart->update(['phone' => '+229 97 00 11 22']);

        $this->run_at('+2 hours');

        $this->assertSame($client->id, Relance::find($cart->fresh()->crm_relance_id)->client_id);
        $this->assertSame(1, Client::where('telephone', '+22997001122')->count());
    }

    public function test_une_commande_whatsapp_n_est_pas_relancee_par_email()
    {
        $order = $this->makeOrder($this->makeUser(), ['Payment_Method' => WHATSAPP]);
        $this->cart(['order_id' => $order->id]);

        $this->run_at('+2 hours');

        Mail::assertNothingQueued();
    }

    public function test_une_commande_en_ligne_en_attente_est_relancee_par_email()
    {
        $order = $this->makeOrder($this->makeUser(), ['Payment_Method' => FEDAPAY]);
        $cart = $this->cart(['order_id' => $order->id]);

        $this->run_at('+2 hours');

        $this->assertSame(1, $cart->fresh()->emails_sent);
        Mail::assertQueued(AbandonedCartMail::class, 1);
    }

    public function test_un_panier_sans_reaction_est_clos_apres_dix_jours()
    {
        $cart = $this->cart();

        $stats = $this->run_at('+11 days');

        $this->assertSame(1, $stats['expired']);
        $this->assertSame(AbandonedCart::STATUS_EXPIRED, $cart->fresh()->status);
        Mail::assertNothingQueued();
    }

    public function test_la_commande_artisan_s_execute_et_est_planifiee_toutes_les_15_minutes()
    {
        $this->artisan('adjia:relance-paniers')->assertExitCode(0);

        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->filter(fn ($e) => str_contains($e->command, 'adjia:relance-paniers'));
        $this->assertCount(1, $events);
        $this->assertSame('*/15 * * * *', $events->first()->expression);
    }
}
