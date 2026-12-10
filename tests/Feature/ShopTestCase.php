<?php

namespace Tests\Feature;

use App\Models\Admin\Order;
use App\Models\Admin\OrderDetails;
use App\Models\Currency;
use App\Models\Menu;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\LocalPaymentPlatformsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use ArrayObject;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * Base des tests e-mails, avis et commande. Base MySQL dédiée « *_test » (voir phpunit.xml), chaque test est
 * annulé en fin d'exécution. Aucun appel réseau : les envois utilisent Mail::fake().
 */
abstract class ShopTestCase extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertStringEndsWith('_test', DB::connection()->getDatabaseName(), 'Ces tests doivent utiliser une base *_test.');
        (new LocalPaymentPlatformsSeeder())->run();
        Setting::updateOrCreate(['slug' => 'cart_enabled'], ['value' => '1']); // le panier est désactivé par défaut : ces tests le réactivent
        Setting::updateOrCreate(['slug' => 'whatsapp'], ['value' => '+229 63 77 87 79']);
        Setting::updateOrCreate(['slug' => 'app_title'], ['value' => 'ADJIA Company']);
        Setting::updateOrCreate(['slug' => 'address'], ['value' => 'Atelier ADJIA']);
        Setting::updateOrCreate(['slug' => 'state'], ['value' => 'Abomey-Calavi']);
        Setting::updateOrCreate(['slug' => 'country'], ['value' => 'Bénin']);
        Setting::updateOrCreate(['slug' => 'call_us'], ['value' => '+229 01 63 77 87 79']);
        Setting::updateOrCreate(['slug' => 'email'], ['value' => 'contact@adjiacompany.test']);
    }

    /** Données minimales pour que la coque du site (en-tête, pied de page) s'affiche dans un test. */
    protected function seedFrontLayout(): void
    {
        foreach (['home', 'about-us', 'contact', 'shop', 'blog'] as $slug) {
            Menu::firstOrCreate(['slug' => $slug], ['en_name' => $slug, 'fr_name' => $slug, 'is_static' => 1, 'status' => 1]);
        }
        Setting::updateOrCreate(['slug' => 'default_currency'], ['value' => 'XOF']);
        foreach (['estimating_delivery' => '2 à 7 jours ouvrés', 'shipping_charge' => '2000', 'tax_percentage' => '0', 'shipping_free_text' => 'Devis gratuit'] as $slug => $value) {
            Setting::updateOrCreate(['slug' => $slug], ['value' => $value]);
        }
        Currency::firstOrCreate(['currency' => 'XOF'], ['iso' => 'xof', 'symbol' => 'FCFA', 'position' => 'after', 'convert_from_usd' => 1]);
        View::share('all_menus', collect());
        View::share('allsettings', new class extends ArrayObject {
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

    protected function makeUser(array $attributes = []): User
    {
        return User::factory()->create($attributes + ['Number' => '+229 97 00 00 01']);
    }

    protected function makeAdmin(): User
    {
        return User::factory()->create(['is_admin' => 1]);
    }

    protected function makeProduct(string $name = 'Plaque gravée', int $price = 5000): int
    {
        return DB::table('products')->insertGetId([
            'en_Product_Name' => $name, 'fr_Product_Name' => $name,
            'en_Product_Slug' => 'p-' . uniqid(), 'fr_Product_Slug' => 'p-' . uniqid(),
            'en_About' => '', 'fr_About' => '', 'en_Description' => '', 'fr_Description' => '',
            'en_AdditionalInformation' => '', 'fr_AdditionalInformation' => '', 'en_ShippingReturn' => '', 'fr_ShippingReturn' => '',
            'Price' => $price, 'Discount_Price' => $price, 'Primary_Image' => 'x.jpg', 'Voucher' => '', 'Quantity' => 10,
        ]);
    }

    protected function makeOrder(?User $user, array $attributes = [], array $billing = []): Order
    {
        return Order::create(array_merge([
            'Order_Number' => strtoupper(substr(md5(uniqid('', true)), 0, 6)),
            'User_Id' => $user?->id,
            'billing_address' => json_encode($billing + ['name' => 'Awa Dossou', 'email' => 'awa@example.test', 'phone' => '+229 97 11 22 33']),
            'shipping_address' => json_encode(['street' => 'Rue 12', 'country' => 'Benin']),
            'Delivery_Charge' => 0, 'Tax' => 0, 'Sub_Total' => 10000, 'Grand_Total' => 10000,
            'Payment_Method' => FEDAPAY, 'Payment_Status' => PAYMENT_PENDING, 'Order_Status' => ORDER_PENDING,
            'txn' => 'txn-' . uniqid(),
        ], $attributes));
    }

    protected function addLine(Order $order, int $productId, string $name = 'Plaque gravée', int $qty = 1, int $price = 5000): OrderDetails
    {
        return OrderDetails::create([
            'Order_Id' => $order->id, 'Product_Id' => $productId, 'Product_Name' => $name,
            'Price' => $price, 'Quantity' => $qty, 'Total_Price' => $qty * $price,
        ]);
    }
}
