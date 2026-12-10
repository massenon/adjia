<?php

namespace Tests\Feature\Payments;

use App\Models\Admin\Order;
use App\Models\Admin\OrderDetails;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\LocalPaymentPlatformsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Base des tests de paiement. Base MySQL dédiée « adjia_refonte_test » (voir phpunit.xml) ;
 * chaque test est annulé en fin d'exécution (DatabaseTransactions) : aucune donnée persistante.
 * Aucun appel réseau réel : les API FedaPay et KKiaPay sont simulées.
 */
abstract class PaymentsTestCase extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        (new LocalPaymentPlatformsSeeder())->run();
        Setting::updateOrCreate(['slug' => 'cart_enabled'], ['value' => '1']); // le panier est désactivé par défaut : ces tests le réactivent
        Setting::updateOrCreate(['slug' => 'whatsapp'], ['value' => '+229 63 77 87 79']);
    }

    protected function makeUser(): User
    {
        return User::factory()->create(['Number' => '+229 97 00 00 01']);
    }

    protected function makeOrder(User $user, string $method, float $total = 10000, array $attributes = []): Order
    {
        return Order::create(array_merge([
            'Order_Number' => strtoupper(substr(md5(uniqid('', true)), 0, 6)),
            'User_Id' => $user->id,
            'billing_address' => json_encode(['name' => 'Awa Dossou', 'email' => 'awa@example.test', 'phone' => '+229 97 11 22 33']),
            'shipping_address' => json_encode(['street' => 'Rue 12', 'state' => 'Littoral', 'zipcode' => '01', 'country' => 'Bénin']),
            'Delivery_Charge' => 0,
            'Tax' => 0,
            'Sub_Total' => $total,
            'Grand_Total' => $total,
            'Payment_Method' => $method,
            'Payment_Status' => PAYMENT_PENDING,
            'Order_Status' => ORDER_PENDING,
            'txn' => 'txn-' . uniqid(),
        ], $attributes));
    }

    protected function addLine(Order $order, string $name, int $qty, float $unitPrice, array $extra = []): OrderDetails
    {
        return OrderDetails::create(array_merge([
            'Order_Id' => $order->id,
            'Product_Id' => 1,
            'Product_Name' => $name,
            'Price' => $unitPrice,
            'Quantity' => $qty,
            'Total_Price' => $qty * $unitPrice,
        ], $extra));
    }
}
