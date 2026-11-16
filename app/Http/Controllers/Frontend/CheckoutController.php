<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutOrderRequest;
use App\Http\Services\Payments\OrderPaymentGateway;
use App\Mail\OrderConfirmationMail;
use App\Models\Admin\Billing;
use App\Models\Admin\Coupon;
use App\Models\Admin\Order;
use App\Models\Admin\OrderDetails;
use App\Models\Admin\Product;
use App\Models\Admin\Shipping;
use App\Models\Currency;
use App\Models\PaymentPlatform;
use App\Models\SeoSetting;
use App\Resolvers\PaymentPlatformResolver;
use App\Services\Emails\AbandonedCartService;
use App\Services\Emails\SafeMailer;
use App\Support\Emails\OrderSummary;
use Illuminate\Http\Request;
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

class CheckoutController extends Controller
{
    /** Modes de commande rattachés à une commande enregistrée : slug de la plateforme => mode de paiement. */
    public const ORDER_GATEWAYS = ['fedapay' => FEDAPAY, 'kkiapay' => KKIAPAY, 'whatsapp' => WHATSAPP];

    /** Modes de paiement en ligne : un panier non payé est relancé par e-mail (si le client y a consenti). */
    private const ONLINE_GATEWAYS = ['fedapay', 'kkiapay'];

    private $grand_total;
    private $discount;
    protected $paymentPlatformResolver;
    private $mailer;
    private $abandonedCarts;

    public function __construct(PaymentPlatformResolver $paymentPlatformResolver, SafeMailer $mailer, AbandonedCartService $abandonedCarts)
    {
        $this->discount = 0;
        $this->paymentPlatformResolver = $paymentPlatformResolver;
        $this->mailer = $mailer;
        $this->abandonedCarts = $abandonedCarts;
    }

    public function checkoutPage()
    {
        if (!Cart::count()) {
            return redirect()->route('front')->with('warning', __('Votre panier est vide'));
        }

        $user = Auth::user();
        $seo = SeoSetting::where('slug', 'checkout')->first();
        $data['content'] = Cart::content();
        $data['currencies'] = Currency::all();
        $data['paymentPlatforms'] = PaymentPlatform::where('status', ACTIVE)->whereIn('slug', array_keys(self::ORDER_GATEWAYS))->get();
        $data['billing'] = $user ? (Billing::where('User_Id', $user->id)->first() ?? $user) : null;
        $data['title'] = optional($seo)->title;
        $data['description'] = optional($seo)->description;
        $data['keywords'] = optional($seo)->keywords;

        return view('front.pages.checkout.checkout', $data);
    }

    public function thankyouPage()
    {
        $data['title'] = __('Commande confirmée');
        $data['description'] = __('Votre commande a bien été enregistrée.');
        $data['keywords'] = __('Commande confirmée');
        return view('front.pages.checkout.thankyou', $data);
    }

    /**
     * Enregistre la commande d'un client connecté ou invité (même formulaire, mêmes règles) puis redirige
     * vers le moyen choisi. Les montants sont toujours recalculés ici à partir du panier de la session.
     */
    public function checkoutOrder(CheckoutOrderRequest $request)
    {
        if (!Cart::count()) {
            return redirect()->route('front')->with('warning', __('Votre panier est vide'));
        }

        $subtotal = (float) Cart::subtotal();
        $tax = tax_amount($subtotal, $request->billing_country);
        $shipping_charge = delivery_charge($request->billing_country);
        $this->grand_total = $subtotal + $tax + $shipping_charge;

        $coupon = $this->applicableCoupon();
        if ($coupon === false) {
            return redirect()->back()->withInput()->with('error', __('Ce code promo a déjà été utilisé.'));
        }
        $this->discount = $coupon ? min((float) $coupon->Amount, $this->grand_total) : 0;

        $this->rememberAddresses($request);

        do {
            $order_number = $this->generateRandomString(6);
        } while (Order::where('Order_Number', $order_number)->exists());

        return $this->placeGatewayOrder($request, $order_number, $shipping_charge, $tax, $subtotal);
    }

    /** Route « valider-invite » : même traitement que pour un client connecté (la commande invité est native). */
    public function guestCheckoutOrder(CheckoutOrderRequest $request)
    {
        return $this->checkoutOrder($request);
    }

    /**
     * Coupon de la session : null s'il n'y en a pas, false s'il a déjà servi à ce client.
     *
     * @return Coupon|null|false
     */
    private function applicableCoupon()
    {
        $coupon = Auth::check() && Session::has('Coupon_Id') ? Coupon::whereId(Session::get('Coupon_Id'))->first() : null;
        if ($coupon && Order::where('Coupon_Id', $coupon->id)->where('User_Id', Auth::id())->exists()) {
            session()->put('couponCode', null);

            return false;
        }

        return $coupon;
    }

    /**
     * Garde l'adresse saisie pour la commande (session) et, pour un client connecté, pour ses prochains achats.
     * L'adresse de livraison est celle de facturation : un seul bloc à remplir.
     */
    private function rememberAddresses(CheckoutOrderRequest $request): void
    {
        $address = [
            'name' => $request->billing_name,
            'email' => $request->billing_email,
            'phone' => $request->billing_phone,
            'street' => $request->billing_street_address,
            'state' => $request->billing_state,
            'zipcode' => null,
            'country' => $request->billing_country,
        ];
        Session::put('billing_address', $address);
        Session::put('shipping_address', $address);
        Session::put('checkout_email', $request->billing_email);
        Session::forget(['billing_id', 'shipping_id']);

        if (Auth::check()) {
            $columns = ['Name' => $address['name'], 'Email' => $address['email'], 'Street' => $address['street'], 'State' => $address['state'], 'Country' => $address['country']];
            Session::put('billing_id', Billing::updateOrCreate(['User_Id' => Auth::id()], $columns)->id);
            Session::put('shipping_id', Shipping::updateOrCreate(['User_Id' => Auth::id()], $columns)->id);
        }
    }

    /**
     * Enregistre la commande (en attente, montant recalculé depuis le panier) puis redirige
     * vers le moyen choisi : FedaPay, KKiaPay ou WhatsApp. En cas d'échec, le panier reste intact.
     */
    private function placeGatewayOrder(CheckoutOrderRequest $request, $order_number, $shipping_charge, $tax, $subtotal)
    {
        $slug = $request->payment;
        $platform = PaymentPlatform::where('slug', $slug)->where('status', ACTIVE)->first();
        $gateway = $platform ? $this->paymentPlatformResolver->resolveService($platform->id) : null;
        if (!$gateway instanceof OrderPaymentGateway || !$gateway->isConfigured()) {
            return redirect()->back()->withInput()->with('error', __("Ce mode de paiement n'est pas disponible pour le moment. Choisissez un autre mode ou commandez via WhatsApp."));
        }

        $result = $this->orederCreate($order_number, $shipping_charge, $tax, $subtotal, $this->discount, $this->grand_total, self::ORDER_GATEWAYS[$slug], PAYMENT_PENDING);
        if (!$result['success']) {
            return redirect()->back()->withInput()->with('error', __('Votre commande n’a pas pu être enregistrée. Votre panier est conservé : vous pouvez réessayer.'));
        }
        $order = $result['order'];

        if (!Auth::check()) {
            // Un invité n'a pas de compte : la session prouve qu'il est l'auteur de la commande (retours de paiement).
            Session::push('guest_orders', $order->Order_Number);
        }
        if ($request->boolean('reminder_consent') && in_array($slug, self::ONLINE_GATEWAYS, true)) {
            $this->abandonedCarts->capture(Cart::content(), [
                'name' => $request->billing_name,
                'email' => $request->billing_email,
                'phone' => $request->billing_phone,
            ], Auth::id(), $order);
        }
        session()->forget('Coupon_Id');
        Cart::destroy();
        $this->mailer->send((new OrderSummary($order))->email(), new OrderConfirmationMail($order));

        try {
            return redirect()->away($gateway->initiate($order));
        } catch (\Throwable $e) {
            Log::error('paiement.initialisation_impossible', ['commande' => $order_number, 'mode' => $slug, 'erreur' => get_class($e)]);
            return redirect()->route('front')->with('error', __('Votre commande :number est enregistrée, mais le paiement n’a pas pu démarrer. Contactez-nous pour la finaliser.', ['number' => $order_number]));
        }
    }

    public function pay($amount, $discount, $currency, $payment_platform, $payment_method)
    {
        $value = $amount - $discount;
        $paymentPlatform = $this->paymentPlatformResolver->resolveService($payment_platform);
        session()->put('paymentPlatformId', $payment_platform);
        return $paymentPlatform->handlePayment($value, $currency, $payment_method);
    }

    public function approval()
    {
        if (session()->has('paymentPlatformId')) {

            $paymentPlatform = $this->paymentPlatformResolver
                ->resolveService(session()->get('paymentPlatformId'));

            $payment =  $paymentPlatform->handleApproval();

            if ($payment['success'] == true) {
                return $this->orderCreateCall(
                    session()->get('order_number'),
                    session()->get('shipping_charge'),
                    session()->get('tax'),
                    session()->get('subtotal'),
                    session()->get('discount'),
                    session()->get('grand_total'),
                    session()->get('payment_method_name')
                );
            }
            return redirect()->back()->with('error', $payment['message']);
        }
        return redirect()->back()->with('error', 'We can not retrieve payment platform. Please,  try again!');
    }

    public function cancelled()
    {
        return redirect()->back()->with('error', 'Payment cancelled!');
    }

    public function orderCreateCall($order_number, $shipping_charge, $tax, $subtotal, $discount, $grand_total, $payment_method, $txn = null)
    {

        $payment_status = $this->paymentStatus($payment_method);
        $order = $this->orederCreate($order_number, $shipping_charge, $tax, $subtotal, $discount, $grand_total, $payment_method, $payment_status, $txn);
        if ($order['success'] == true) {
            session()->forget('Coupon_Id');
            Cart::destroy();
            return redirect()->route('checkout.thankyou_page')->with('success', 'Order successfully created!');
        }
        return redirect()->back()->with('error', 'Order not accepted');
    }

    public function paymentStatus($payment_method)
    {
        if ($payment_method == STRIPE || $payment_method == PAYPAL) {
            return PAYMENT_SUCCESS;
        }
        return PAYMENT_PENDING;
    }

    /**
     * Enregistre la commande et ses lignes dans une transaction : en cas d'erreur rien n'est écrit
     * et le panier de la session reste intact.
     */
    public function orederCreate($order_number, $shipping_charge, $tax, $subtotal, $discount, $grand_total, $payment_method, $payment_status, $txn = null)
    {
        $data = ['success' => false, 'data' => []];
        try {
            $order = DB::transaction(function () use ($order_number, $shipping_charge, $tax, $subtotal, $discount, $grand_total, $payment_method, $payment_status, $txn) {
                $order = Order::create([
                    'Order_Number' => $order_number,
                    'User_Id' => Auth::check() ? Auth::id() : null,
                    'Billing_Id' => session('billing_id'),
                    'Shipping_Id' => session('shipping_id'),
                    'billing_address' => json_encode(Session::get('billing_address'), true),
                    'shipping_address' => json_encode(Session::get('shipping_address'), true),
                    'Delivery_Charge' => $shipping_charge,
                    'Tax' => $tax,
                    'Sub_Total' => $subtotal,
                    'Coupon_Id' => Session::get('Coupon_Id'),
                    'Coupon_Amount' => $discount,
                    'Grand_Total' => $grand_total - $discount,
                    'Is_Free_Delivery' => false,
                    'Is_Order_Successful' => false,
                    'Is_Order_Completed' => false,
                    'Payment_Method' => $payment_method,
                    'Payment_Status' => $payment_status,
                    'Order_Status' => ORDER_PENDING,
                    'txn' => $txn != null ? $txn : randomString(8),
                ]);
                foreach (Cart::content() as $item) {
                    $this->subQtyProduct($item->id, $item->qty);
                    OrderDetails::create([
                        'Order_Id' => $order->id,
                        'Product_Id' => $item->id,
                        'Product_Name' => $item->name,
                        'Image' => $item->options->image,
                        'Price' => $item->price,
                        'Color' => $item->options->color,
                        'Size' => $item->options->size,
                        'Quantity' => $item->qty,
                        'Total_Price' => $item->price * $item->qty,
                    ]);
                }

                return $order;
            });
        } catch (\Throwable $e) {
            Log::error('commande.enregistrement_impossible', ['commande' => $order_number, 'erreur' => get_class($e)]);

            return $data;
        }

        session()->put('Coupon_Id', null);
        session()->put('couponCode', null);
        session()->put('CouponAmount', 0);
        session()->put('order_id', $order->id);
        session()->put('checkout_number', $order->Order_Number);
        $data['success'] = true;
        $data['order'] = $order;

        return $data;
    }

    public function subQtyProduct($product_id, $qty)
    {
        $product = Product::whereId($product_id)->first();
        if ($product) {
            $product->update(['Quantity' => max(0, $product->Quantity - $qty)]);
        }
    }

    public function redirectStripePage()
    {
        $data['currencies'] = Currency::all();
        $data['paymentPlatforms'] = PaymentPlatform::all();
        return view('front.pages.checkout.stripe', $data);
    }

    public  function generateRandomString($length = 20)
    {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charactersLength - 1)];
        }
        return $randomString;
    }

    public function getTaxAmount(Request $request)
    {
        $data = [
            'success' => false,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'tax_show' => 0,
            'total_cost' => 0,
            'total_cost_curr' => 0,
            'delivery_charge' => 0,
            'delivery_charge_curr' => 0,
        ];
        $data['tax_rate'] = tax_rate($request->country);
        $data['tax_amount'] = tax_amount(Cart::subtotal(), $request->country);
        $data['tax_show'] =   currencyConverter(tax_amount(Cart::subtotal(), $request->country));
        $data['delivery_charge'] = delivery_charge($request->country);
        $data['delivery_charge_curr'] =  currencyConverter(delivery_charge($request->country));
        $data['total_cost'] = Cart::subtotal() + delivery_charge($request->country) + tax_amount(Cart::subtotal(), $request->country) - Session::get('CouponAmount');
        $data['total_cost_curr'] =  currencyConverter(Cart::subtotal() + delivery_charge($request->country) + tax_amount(Cart::subtotal(), $request->country) - Session::get('CouponAmount'));
        $data['success'] = true;
        return $data;
    }

    public function orderTrack(Request $request)
    {
        $order = Order::where('Order_Number', $request->order_number)->with('order_details', 'order_details.product')->first();
        if (is_null($order)) {
            return redirect()->back()->with('error', __('Aucune commande trouvée.'));
        }
        $data['order'] = Order::where('Order_Number', $request->order_number)->with('order_details', 'order_details.product')->first();
        $data['title'] = __('Suivi de commande');
        $data['description'] = __('Suivez l’état de votre commande.');
        $data['keywords'] = __('Suivi de commande');
        return view('front.pages.checkout.order-track', $data);
    }
}
