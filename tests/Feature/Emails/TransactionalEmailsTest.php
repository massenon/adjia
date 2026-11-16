<?php

namespace Tests\Feature\Emails;

use App\Mail\ContactAutoReplyMail;
use App\Mail\NewsletterWelcomeMail;
use App\Mail\OrderStatusMail;
use App\Mail\PaymentReceivedMail;
use App\Mail\ReviewRequestMail;
use App\Models\Admin\Subscribe;
use App\Models\Front\Contactus;
use App\Services\Emails\EmailOptOutService;
use App\Services\Emails\ReviewRequester;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\ShopTestCase;

class TransactionalEmailsTest extends ShopTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_le_paiement_confirme_envoie_le_recu_une_seule_fois()
    {
        $order = $this->makeOrder($this->makeUser());
        $this->addLine($order, $this->makeProduct());

        $order->update(['Payment_Status' => PAYMENT_SUCCESS]);
        $order->update(['txn' => 'autre-reference']);

        Mail::assertQueued(PaymentReceivedMail::class, 1);
        Mail::assertQueued(PaymentReceivedMail::class, fn ($m) => $m->hasTo('awa@example.test'));
    }

    public function test_chaque_statut_notifie_envoie_un_email_de_suivi_et_les_autres_non()
    {
        $order = $this->makeOrder($this->makeUser());
        $this->addLine($order, $this->makeProduct());

        foreach ([ORDER_PROCESSING, ORDER_SHIPPED, ORDER_DELIVERED] as $status) {
            $order->update(['Order_Status' => $status]);
            Mail::assertQueued(OrderStatusMail::class, fn ($m) => $m->status === $status);
        }
        $order->update(['Order_Status' => ORDER_CANCELLED]);

        Mail::assertQueued(OrderStatusMail::class, 3);
    }

    public function test_pas_d_email_sans_adresse_pour_un_client_invite()
    {
        $order = $this->makeOrder(null, [], ['email' => null]);

        $order->update(['Payment_Status' => PAYMENT_SUCCESS]);

        Mail::assertNothingQueued();
    }

    public function test_l_inscription_newsletter_et_le_formulaire_de_contact_envoient_un_accuse()
    {
        Subscribe::create(['Subscribe' => 'nouveau@example.test']);
        Contactus::create(['FirstName' => 'Awa', 'LastName' => 'D', 'Email' => 'awa@example.test', 'ContactNumber' => '+22997000000', 'Message' => 'Je souhaite un devis.']);

        Mail::assertQueued(NewsletterWelcomeMail::class, fn ($m) => $m->hasTo('nouveau@example.test'));
        Mail::assertQueued(ContactAutoReplyMail::class, fn ($m) => $m->hasTo('awa@example.test'));
    }

    public function test_un_desinscrit_ne_recoit_plus_la_newsletter_mais_garde_les_emails_de_commande()
    {
        app(EmailOptOutService::class)->optOut('awa@example.test');

        Subscribe::create(['Subscribe' => 'awa@example.test']);
        $order = $this->makeOrder($this->makeUser());
        $order->update(['Payment_Status' => PAYMENT_SUCCESS]);

        Mail::assertNotQueued(NewsletterWelcomeMail::class);
        Mail::assertQueued(PaymentReceivedMail::class, 1);
    }

    public function test_la_demande_d_avis_part_trois_jours_apres_la_livraison_une_seule_fois()
    {
        $now = Carbon::parse('2026-11-20 10:00:00');
        Carbon::setTestNow($now);
        $order = $this->makeOrder($this->makeUser());
        $this->addLine($order, $this->makeProduct());
        $order->update(['Order_Status' => ORDER_DELIVERED]);

        $this->assertSame(0, app(ReviewRequester::class)->run($now->copy()->addDays(2)));
        $this->assertSame(1, app(ReviewRequester::class)->run($now->copy()->addDays(3)));
        $this->assertSame(0, app(ReviewRequester::class)->run($now->copy()->addDays(4)));

        Mail::assertQueued(ReviewRequestMail::class, 1);
        Carbon::setTestNow();
    }

    public function test_la_commande_de_demande_d_avis_est_planifiee_toutes_les_heures()
    {
        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->filter(fn ($e) => str_contains($e->command, 'adjia:demandes-avis'));

        $this->assertCount(1, $events);
        $this->assertSame('0 * * * *', $events->first()->expression);
    }
}
