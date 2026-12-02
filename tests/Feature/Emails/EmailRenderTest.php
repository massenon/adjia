<?php

namespace Tests\Feature\Emails;

use PHPUnit\Framework\Attributes\DataProvider;

use App\Support\Emails\EmailSamples;
use Tests\Feature\ShopTestCase;

class EmailRenderTest extends ShopTestCase
{
    #[DataProvider('keys')]
    public function test_chaque_email_se_rend_en_html_et_en_texte_avec_la_marque_et_les_coordonnees($key)
    {
        $mail = EmailSamples::make($key);

        $html = $mail->render();
        $text = $mail->renderText();

        $this->assertStringContainsString('lang="fr"', $html);
        $this->assertStringContainsString('#986848', $html);
        $this->assertStringContainsString('Abomey-Calavi', $html);
        $this->assertStringContainsString('https://wa.me/22963778779', $html);
        $this->assertStringContainsString('prefers-color-scheme: dark', $html);
        $this->assertStringContainsString('Abomey-Calavi', $text);
        $this->assertStringContainsString('+229 01 63 77 87 79', $text);
        $this->assertStringNotContainsString('<', $text, 'La version texte ne doit contenir aucune balise.');
        $this->assertStringNotContainsString('&#039;', $text);
    }

    public static function keys(): array
    {
        return array_map(fn ($k) => [$k], array_keys(EmailSamples::labels()));
    }

    public function test_les_messages_commerciaux_ont_un_lien_de_desinscription_signe_pas_les_messages_de_service()
    {
        $relance = EmailSamples::make('relance-1')->render();
        $this->assertMatchesRegularExpression('#href="http[^"]*emails/desinscription\?[^"]*signature=#', html_entity_decode($relance));
        $this->assertStringContainsString('Me désinscrire', $relance);

        $confirmation = EmailSamples::make('confirmation')->render();
        $this->assertStringNotContainsString('Me désinscrire', $confirmation);
        $this->assertStringContainsString('Message de service', $confirmation);
    }

    public function test_la_relance_montre_les_articles_le_total_et_un_bouton_unique_sans_fausse_urgence()
    {
        foreach ([1, 2, 3] as $step) {
            $html = EmailSamples::make('relance-' . $step)->render();
            $this->assertStringContainsString('Enseigne lumineuse sur mesure', $html);
            $this->assertStringContainsString('47' . "\u{202F}" . '000' . "\u{00A0}" . 'FCFA', $html);
            $this->assertStringContainsString('Finaliser ma commande', $html);
            $this->assertStringContainsString('/panier/reprendre/' . str_repeat('a', 40), $html);
            $this->assertStringContainsString('wa.me/22963778779?text=', $html);
            $this->assertDoesNotMatchRegularExpression('/(%|remise|promo|dernières? heures|dépêchez|stock limité|expire)/iu', strip_tags(preg_replace('#<head>.*?</head>#s', '', $html)));
        }
    }

    public function test_le_mail_de_statut_refuse_un_statut_non_notifie()
    {
        $this->expectException(\InvalidArgumentException::class);
        new \App\Mail\OrderStatusMail(new \App\Models\Admin\Order(), ORDER_CANCELLED);
    }
}
