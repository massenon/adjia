<?php

namespace Tests\Feature\Chat;

use App\Models\Admin\Order;
use App\Models\Chat\ChatConversation;
use App\Models\Menu;
use App\Models\Setting;
use App\Services\Chat\ConversationToken;
use Database\Seeders\ChatKbSeeder;
use Database\Seeders\ChatPermissionsSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Feature\Crm\CrmTestCase;

/** Base des tests de l'assistant : KB initiale, réglages du site, aucun appel réseau réel. */
abstract class ChatTestCase extends CrmTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['chat.anthropic.key' => null]);
        foreach (['whatsapp' => '+229 63 77 87 79', 'call_us' => '+229 01 63 77 87 79', 'address' => 'Atelier ADJIA', 'state' => 'Abomey-Calavi', 'country' => 'Bénin', 'email' => 'contact@exemple.test', 'estimating_delivery' => '2 à 7 jours ouvrés'] as $slug => $valeur) {
            Setting::updateOrCreate(['slug' => $slug], ['value' => $valeur]);
        }
        // Les pages d'erreur (403, 404) utilisent la mise en page du site : elle lit ces menus.
        foreach (['home' => 'Accueil', 'about-us' => 'À propos', 'blog' => 'Blog', 'contact' => 'Contact', 'shop' => 'Boutique'] as $slug => $nom) {
            Menu::unguarded(fn () => Menu::updateOrCreate(['slug' => $slug], ['en_name' => $nom, 'fr_name' => $nom, 'is_static' => 1, 'status' => 1, 'url' => '/']));
        }
        \Illuminate\Support\Facades\View::share('all_menus', collect());
        $this->seed(ChatKbSeeder::class);
        $this->seed(ChatPermissionsSeeder::class);
        Cache::flush();
        RateLimiter::clear('chat');
    }

    protected function conversation(): ChatConversation
    {
        return app(ConversationToken::class)->creer('empreinte-test');
    }

    protected function cid(ChatConversation $c): string
    {
        return app(ConversationToken::class)->jeton($c);
    }

    protected function commande(string $numero = 'CMD-TEST-1', array $surcharge = []): Order
    {
        return Order::create($surcharge + [
            'Order_Number' => $numero, 'Order_Status' => ORDER_PROCESSING, 'Payment_Status' => PAYMENT_SUCCESS, 'Grand_Total' => 25000,
            'billing_address' => json_encode(['name' => 'Awa Test', 'email' => 'awa.commande@exemple.test', 'phone' => '+229 01 66 00 11 22']),
        ]);
    }
}
