<?php

namespace Tests\Feature\Emails;

use App\Support\Emails\EmailSamples;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Feature\ShopTestCase;

class EmailPreviewTest extends ShopTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // La coque admin lit des réglages du site que la base de test n'a pas.
        View::share('allsettings', new class extends \ArrayObject {
            public function offsetExists($key): bool
            {
                return true;
            }

            public function offsetGet($key): mixed
            {
                return '';
            }
        });
    }

    public function test_l_apercu_est_reserve_aux_administrateurs()
    {
        foreach (['/admin/emails/apercu', '/admin/emails/apercu/confirmation'] as $url) {
            $this->assertNotSame(200, $this->get($url)->getStatusCode());
            $this->assertNotSame(200, $this->actingAs($this->makeUser())->get($url)->getStatusCode());
        }
    }

    public function test_un_administrateur_voit_chaque_email_avec_des_donnees_factices()
    {
        $admin = $this->makeAdmin();

        foreach (array_keys(EmailSamples::labels()) as $key) {
            $this->actingAs($admin)->get('/admin/emails/apercu/' . $key)->assertOk()->assertSee('ADJIA Company', false);
        }
        $this->actingAs($admin)->get('/admin/emails/apercu/confirmation')->assertSee('DEMO42', false);
        $this->actingAs($admin)->get('/admin/emails/apercu/confirmation?format=texte')
            ->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->assertSee('DEMO42');

        // La page 404 du site dépend de réglages absents de la base de test : on vérifie l'exception levée.
        $this->withoutExceptionHandling();
        $this->expectException(NotFoundHttpException::class);
        $this->actingAs($admin)->get('/admin/emails/apercu/inconnu');
    }

    public function test_la_page_d_apercu_liste_les_emails()
    {
        $this->actingAs($this->makeAdmin())->get('/admin/emails/apercu?type=relance-2')
            ->assertOk()->assertSee('Relance panier 2 (24 h)')->assertSee('Aperçu des e-mails');
    }
}
