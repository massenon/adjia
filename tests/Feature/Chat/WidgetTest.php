<?php

namespace Tests\Feature\Chat;

use App\Services\Chat\ChatSettings;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Seo\SeoTestCase;

/** La bulle est rendue une seule fois, sans charger le JS ni le CSS du chat au démarrage. */
class WidgetTest extends SeoTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::forget('chat.parametres');
    }

    public function test_la_page_ne_contient_que_la_bulle_et_son_chargeur()
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'id="adjia-chat-btn"'));
        $this->assertSame(0, preg_match('#<script[^>]+src="[^"]*chat\.js#', $html), 'chat.js ne doit pas être chargé au démarrage');
        $this->assertSame(0, preg_match('#<link[^>]+href="[^"]*chat\.css#', $html), 'chat.css ne doit pas être chargé au démarrage');
        $this->assertStringContainsString('data-js="', $html);
        $this->assertStringContainsString('aria-haspopup="dialog"', $html);
        $this->assertStringContainsString('aria-keyshortcuts="Alt+Shift+C"', $html);

        preg_match('#<script>\s*\(function\(\)\{var b=document\.getElementById\(\'adjia-chat-btn\'\).*?</script>#s', $html, $m);
        $this->assertNotEmpty($m);
        $this->assertLessThan(1300, strlen($m[0]), 'le chargeur doit rester minuscule');
    }

    public function test_assistant_desactive_aucune_bulle()
    {
        app(ChatSettings::class)->save(['actif' => '0']);

        $this->get('/')->assertOk()->assertDontSee('adjia-chat-btn');
    }
}
