<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutOrderRequest;
use App\Http\Services\BasePaymentService;
use App\Http\Services\InstamojoService;
use App\Http\Services\PaymentService;
use App\Http\Services\Payments\OrderPaymentGateway;
use App\Jobs\OrderConfirmMail;
use App\Library\SslCommerz\SslCommerzNotification;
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
use Illuminate\Http\Request;
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;
use Razorpay\Api\Api;

class CheckoutController extends Controller
{
    /** Modes de commande rattachés à une commande enregistrée : slug de la plateforme => mode de paiement. */
    private const ORDER_GATEWAYS = ['fedapay' => FEDAPAY, 'kkiapay' => KKIAPAY, 'whatsapp' => WHATSAPP];

    private $grand_total;
    private $discount;
    protected $paymentPlatformResolver;
    public function __construct(PaymentPlatformResolver $paymentPlatformResolver)
    {
        $this->discount = 0;
        $this->paymentPlatformResolver = $paymentPlatformResolver;
    }
    public function checkoutPage()
    {
        $check = Cart::count();
        if ($check) {
            $data['content'] = Cart::content();
            $data['currencies'] = Currency::all();
            $data['paymentPlatforms'] = PaymentPlatform::where('status', ACTIVE)->get();
            $data['billing'] = Billing::where('User_Id', Auth::id())->first() ?? Auth::user();
            $data['shipping'] = Shipping::where('User_Id', Auth::id())->first();
            $seo = SeoSetting::where('slug', 'checkout')->first();
            $data['title'] = $seo->title;
            $data['description'] = $seo->description;
            $data['keywords'] = $seo->keywords;
            return view('front.pages.checkout.checkout', $data);
        } else {
            return redirect()->route('front')->with('warning', __('Votre panier est vide'));
        }
    }

    public function thankyouPage()
    {
        $data['title'] = __('Commande confirmée');
        $data['description'] = __('Votre commande a bien été enregistrée.');
        $data['keywords'] = __('Commande confirmée');
        return view('front.pages.checkout.thankyou', $data);
    }
    public function checkoutOrder(Request $request)
    {
        if (Auth::check()) {
            $request->validate([
                'billing_name' => 'required',
                'billing_email' => 'required|email',
                'billing_phone' => 'required|string|max:30',
                'billing_street_address' => 'required',
                'billing_zipcode' => 'required',
                'billing_country' => 'required',

                'shipping_name' => 'required',
                'shipping_email' => 'required|email',
                'shipping_street_address' => 'required',
                'shipping_state' => 'required',
                'shipping_zipcode' => 'required',
                'shipping_country' => 'required',
            ], [
                'billing_phone.required' => 'Le numéro de téléphone est obligatoire.',
                'shipping_name.required' => 'Le nom de livraison est obligatoire.',
                'shipping_email.required' => "L'e-mail de livraison est obligatoire.",
                'shipping_street_address.required' => "L'adresse de livraison est obligatoire.",
                'shipping_state.required' => 'La région de livraison est obligatoire.',
                'shipping_zipcode.required' => 'Le code postal de livraison est obligatoire.',
                'shipping_country.required' => 'Le pays de livraison est obligatoire.',
            ]);

            $user_id = Auth::id();
            try {
                $subtotal = Cart::subtotal();
                $tax = tax_amount($subtotal, $request->billing_country);
                $shipping_charge = delivery_charge($request->billing_country);
                $this->grand_total = $subtotal + $tax + $shipping_charge;

                // address
                if (hasBlillingAddress($user_id) == 1) {
                    $billing_create = $this->updateBillingAddress($request, $user_id);
                } else {
                    $billing_create = $this->createBillingAddress($request, $user_id);
                }
                if (hasShippingAddress($user_id) == 1) {
                    $shipping_create = $this->updateShippingAddress($request, $user_id);
                } else {
                    $shipping_create = $this->createShippingAddress($request, $user_id);
                }

                $billing_address = [
                    'name' => $billing_create->Name,
                    'email' => $billing_create->Email,
                    'phone' => $request->billing_phone,
                    'street' => $billing_create->Street,
                    'state' => $billing_create->State,
                    'zipcode' => $billing_create->Zipcode,
                    'country' => $billing_create->Country,
                ];

                $shipping_addresss = [
                    'name' => $shipping_create->Name,
                    'email' => $shipping_create->Email,
                    'street' => $shipping_create->Street,
                    'state' => $shipping_create->State,
                    'zipcode' => $shipping_create->Zipcode,
                    'country' => $shipping_create->Country
                ];

                Session::put('billing_address', $billing_address);
                Session::put('shipping_address', $shipping_addresss);
                Session::put('checkout_email', $billing_create->Email);

                do {
                    $order_number = $this->generateRandomString(6);
                    $exists_order_number = Order::where('Order_Number', $order_number)->exists();
                } while ($exists_order_number);
                if (Session::has('Coupon_Id')) {
                    $coupon = Coupon::whereId(Session::get('Coupon_Id'))->first();
                    if ($coupon) {
                        $orderCoupon = Order::where('Coupon_Id', $coupon->id)->where('User_Id', $user_id)->count();
                        if ($orderCoupon != 0) {
                            session()->put('couponCode', null);
                            return redirect()->back()->with('error', 'Already used coupon Code');
                        }
                        $this->discount = $coupon->Amount;
                    }
                }

                session()->put('order_number', $order_number);
                session()->put('shipping_charge', $shipping_charge);
                session()->put('subtotal', $subtotal);
                session()->put('discount', $this->discount);
                session()->put('grand_total', $this->grand_total);
                session()->put('tax', $tax);
                if ($request->payment == 'creditcard') {
                    session()->put('payment_method_name', STRIPE);
                    return  $this->pay($this->grand_total * (conversion_rate('USD') ? conversion_rate('USD') : 0), $this->discount, 'USD', 2, $request->payment_method);
                } elseif ($request->payment == 'sslcommerz') {
                    $tran_id = uniqid();
                    $post_data = array();
                    $post_data['total_amount'] = $this->grand_total * (conversion_rate('BDT') ? conversion_rate('BDT') : 0); # You cant not pay less than 10
                    $post_data['currency'] = "BDT";
                    $post_data['tran_id'] = $tran_id; // tran_id must be unique

                    # CUSTOMER INFORMATION
                    $post_data['cus_name'] = $request->billing_name;
                    $post_data['cus_email'] = $request->billing_email;
                    $post_data['cus_add1'] = $request->billing_street_address;
                    $post_data['cus_add2'] = "";
                    $post_data['cus_city'] = $request->billing_state;
                    $post_data['cus_state'] = $request->billing_state;
                    $post_data['cus_postcode'] = $request->billing_zipcode;
                    $post_data['cus_country'] = $request->billing_country;
                    $post_data['cus_phone'] = '8801XXXXXXXXX';
                    $post_data['cus_fax'] = "";

                    # SHIPMENT INFORMATION
                    $post_data['ship_name'] = $request->shipping_name;
                    $post_data['ship_add1'] = $request->shipping_street_address;
                    $post_data['ship_add2'] = "";
                    $post_data['ship_city'] = $request->shipping_state;
                    $post_data['ship_state'] = $request->shipping_state;
                    $post_data['ship_postcode'] = $request->shipping_zipcode;
                    $post_data['ship_phone'] = "";
                    $post_data['ship_country'] = $request->shipping_country;

                    $post_data['shipping_method'] = "sslcommerz";
                    $post_data['product_name'] = "Computer";
                    $post_data['product_category'] = "Goods";
                    $post_data['product_profile'] = "physical-goods";

                    $this->orderCreateCall($order_number, $shipping_charge, $tax, $subtotal, $this->discount, $this->grand_total, SSLCOMMERZ, $post_data['tran_id']);

                    $sslc = new SslCommerzNotification();
                    $payment_options = $sslc->makePayment($post_data, 'hosted');
                    if (!is_array($payment_options)) {
                        print_r($payment_options);
                        $payment_options = array();
                    }
                } elseif ($request->payment == 'paypal') {
                    session()->put('payment_method_name', PAYPAL);
                    return  $this->pay($this->grand_total * (conversion_rate('USD') ? conversion_rate('USD') : 0), $this->discount, 'USD', 1, $request->payment_method);
                } elseif ($request->payment == MOLLIE) {
                    $this->orderCreateCall($order_number, $shipping_charge, $tax, $subtotal, $this->discount, $this->grand_total, MOLLIE);
                    $object = [
                        'id' => $order_number,
                        'payment_method' => MOLLIE,
                        'currency' => 'USD'
                    ];
                    $total = $this->grand_total * (conversion_rate('USD') ? conversion_rate('USD') : 0);
                    $total = number_format($total, 2, '.', '');
                    $getWay = new BasePaymentService($object);
                    $responseData = $getWay->makePayment($total);

                    if ($responseData['success']) {
                        $order = Order::where('Order_Number', $order_number)->first();
                        $order->txn = $responseData['payment_id'];
                        $order->save();
                        return Redirect::away($responseData['redirect_url']);
                    } else {
                        return redirect()->back()->with('error', 'Something went wrong!');
                    }
                } elseif ($request->payment == PAYSTACK) {
                    $this->orderCreateCall($order_number, $shipping_charge, $tax, $subtotal, $this->discount, $this->grand_total, PAYSTACK);
                    $object = [
                        'id' => $order_number,
                        'payment_method' => PAYSTACK,
                        'currency' => 'NGN'
                    ];
                    $total = $this->grand_total * (conversion_rate('NGN') ? conversion_rate('NGN') : 0);
                    $total = number_format($total, 2, '.', '');
                    $getWay = new BasePaymentService($object);
                    $responseData = $getWay->makePayment($total);

                    if ($responseData['success']) {
                        $order = Order::where('Order_Number', $order_number)->first();
                        $order->txn = $responseData['payment_id'];
                        $order->save();
                        return Redirect::away($responseData['redirect_url']);
                    } else {
                        return redirect()->back()->with('error', 'Something went wrong!');
                    }
                } elseif ($request->payment == INSTAMOJO) {
                    $this->orderCreateCall($order_number, $shipping_charge, $tax, $subtotal, $this->discount, $this->grand_total, INSTAMOJO);
                    $object = [
                        'id' => $order_number,
                        'payment_method' => INSTAMOJO,
                        'currency' => 'INR'
                    ];
                    $total = $this->grand_total * (conversion_rate('INR') ? conversion_rate('INR') : 0);
                    $total = number_format($total, 2, '.', '');
                    $getWay = new InstamojoService($object);
                    $responseData = $getWay->makePayment($total);

                    if ($responseData['success']) {
                        $order = Order::where('Order_Number', $order_number)->first();
                        $order->txn = $responseData['payment_id'];
                        $order->save();
                        return Redirect::away($responseData['redirect_url']);
                    } else {
                        return redirect()->back()->with('error', 'Something went wrong!');
                    }
                } elseif ($request->payment == 'COD') {
                    return $this->orderCreateCall($order_number, $shipping_charge, $tax, $subtotal, $this->discount, $this->grand_total, COD);
                } elseif ($request->payment == 'bank') {
                    if ($request->bank_transaction_number != null) {
                        return $this->orderCreateCall($order_number, $shipping_charge, $tax, $subtotal, $this->discount, $this->grand_total, BANK_TRANSFER, $request->bank_transaction_number);
                    } else {
                        return redirect()->back()->with('error', 'Bank Transaction Number is Required.');
                    }
                } elseif ($request->payment == 'razorpay') {
                    $api = new Api(env('RAZORPAY_KEY'), env('RAZORPAY_SECRET'));
                    $payment = $api->payment->fetch($request->razorpay_payment_id);
                    try {
                        $response = $api->payment->fetch($request->razorpay_payment_id)->capture(array('amount' => $payment['amount']));
                        return $this->orderCreateCall($order_number, $shipping_charge, $tax, $subtotal, $this->discount, $this->grand_total, RAZORPAY, $request->razorpay_payment_id);
                    } catch (\Exception $e) {
                        return redirect()->back()->with('error', 'something went wrong in razorpay.');
                    }
                } elseif (isset(self::ORDER_GATEWAYS[$request->payment])) {
                    return $this->placeGatewayOrder($request->payment, $order_number, $shipping_charge, $tax, $subtotal);
                } else {
                    return redirect()->back()->with('error', 'Payment method is required');
                }
            } catch (\Exception $e) {
                return redirect()->back()->with('error', 'Something went wrong');
            }
        } else {
            return redirect()->back()->with('error', 'Please sign in');
        }
    }

    public function guestCheckoutOrder(Request $request)
    {
        $request->validate([
            'billing_name' => 'required',
            'billing_email' => 'required|email',
            'billing_street_address' => 'required',
            'billing_zipcode' => 'required',
            'billing_country' => 'required',

            'shipping_name' => 'required',
            'shipping_email' => 'required|email',
            'shipping_street_address' => 'required',
            'shipping_state' => 'required',
            'shipping_zipcode' => 'required',
            'shipping_country' => 'required',
        ], [
            'shipping_name' => 'The name field is required.',
            'shipping_email' => 'The email field is required.',
            'shipping_street_address' => 'The address field is required.',
            'shipping_state' => 'The state field is required.',
            'shipping_zipcode' => 'The zip code field is required.',
            'shipping_country' => 'The country field is required.',
        ]);

        $billing_address = [
            'name' => $request->billing_name,
            'email' => $request->billing_email,
            'street' => $request->billing_street_address,
            'state' => $request->billing_state,
            'zipcode' => $request->billing_zipcode,
            'country' => $request->billing_country,
        ];

        $shipping_addresss = [
            'name' => $request->shipping_name,
            'email' => $request->shipping_email,
            'street' => $request->shipping_street_address,
            'state' => $request->shipping_state,
            'zipcode' => $request->shipping_zipcode,
            'country' => $request->shipping_country
        ];
        Session::put('billing_address', $billing_address);
        Session::put('shipping_address', $shipping_addresss);
        Session::put('checkout_email', $request->billing_email);

        $subtotal = Cart::subtotal();
        $tax = tax_amount($subtotal, $request->billing_country);
        $shipping_charge = delivery_charge($request->billing_country);
        $this->grand_total = $subtotal + $tax + $shipping_charge;

        do {
            $order_number = $this->generateRandomString(6);
            $exists_order_number = Order::where('Order_Number', $order_number)->exists();
        } while ($exists_order_number);

        if (Auth::check() && Session::has('Coupon_Id')) {
            $user_id = Auth::id();
            if (hasBlillingAddress($user_id) == 1) {
                $this->updateBillingAddress($request, $user_id);
            } else {
                $this->createBillingAddress($request, $user_id);
            }

            if (hasShippingAddress($user_id) == 1) {
                $this->updateShippingAddress($request, $user_id);
            } else {
                $this->createShippingAddress($request, $user_id);
            }
            $coupon = Coupon::whereId(Session::get('Coupon_Id'))->first();
            if ($coupon) {
                $orderCoupon = Order::where('Coupon_Id', $coupon->id)->where('User_Id', $user_id)->count();
                if ($orderCoupon != 0) {
                    session()->put('couponCode', null);
                    return redirect()->back()->with('error', 'Already used coupon Code');
                }
                $this->discount = $coupon->Amount;
            }
        }

        session()->put('order_number', $order_number);
        session()->put('shipping_charge', $shipping_charge);
        session()->put('subtotal', $subtotal);
        session()->put('discount', $this->discount);
        session()->put('grand_total', $this->grand_total);
        session()->put('tax', $tax);

        if ($request->payment == 'creditcard') {
            session()->put('payment_method_name', STRIPE);
            return  $this->pay($this->grand_total, $this->discount, 'USD', 2, $request->payment_method);
        } elseif ($request->payment == 'sslcommerz') {
            $tran_id = uniqid();
            $post_data = array();
            $post_data['total_amount'] = $this->grand_total; # You cant not pay less than 10
            $post_data['currency'] = "BDT";
            $post_data['tran_id'] = $tran_id; // tran_id must be unique

            # CUSTOMER INFORMATION
            $post_data['cus_name'] = $request->billing_name;
            $post_data['cus_email'] = $request->billing_email;
            $post_data['cus_add1'] = $request->billing_street_address;
            $post_data['cus_add2'] = "";
            $post_data['cus_city'] = $request->billing_state;
            $post_data['cus_state'] = $request->billing_state;
            $post_data['cus_postcode'] = $request->billing_zipcode;
            $post_data['cus_country'] = $request->billing_country;
            $post_data['cus_phone'] = '8801XXXXXXXXX';
            $post_data['cus_fax'] = "";

            # SHIPMENT INFORMATION
            $post_data['ship_name'] = $request->shipping_name;
            $post_data['ship_add1'] = $request->shipping_street_address;
            $post_data['ship_add2'] = "";
            $post_data['ship_city'] = $request->shipping_state;
            $post_data['ship_state'] = $request->shipping_state;
            $post_data['ship_postcode'] = $request->shipping_zipcode;
            $post_data['ship_phone'] = "";
            $post_data['ship_country'] = $request->shipping_country;

            $post_data['shipping_method'] = "sslcommerz";
            $post_data['product_name'] = "Computer";
            $post_data['product_category'] = "Goods";
            $post_data['product_profile'] = "physical-goods";

            $this->orderCreateCall($order_number, $shipping_charge, $tax, $subtotal, $this->discount, $this->grand_total, SSLCOMMERZ, $post_data['tran_id']);

            $sslc = new SslCommerzNotification();
            $payment_options = $sslc->makePayment($post_data, 'hosted');
            if (!is_array($payment_options)) {
                print_r($payment_options);
                $payment_options = array();
            }
        } elseif ($request->payment == 'paypal') {
            session()->put('payment_method_name', PAYPAL);
            return  $this->pay($this->grand_total, $this->discount, 'USD', 1, $request->payment_method);
        } elseif ($request->payment == 'COD') {
            return $this->orderCreateCall($order_number, $shipping_charge, $tax, $subtotal, $this->discount, $this->grand_total, COD);
        } elseif ($request->payment == 'bank') {
            if ($request->bank_transaction_number != null) {
                return $this->orderCreateCall($order_number, $shipping_charge, $tax, $subtotal, $this->discount, $this->grand_total, BANK_TRANSFER, $request->bank_transaction_number);
            } else {
                return redirect()->back()->with('error', 'Bank Transaction Number is Required.');
            }
        } elseif ($request->payment == 'razorpay') {
            $api = new Api(env('RAZORPAY_KEY'), env('RAZORPAY_SECRET'));
            $payment = $api->payment->fetch($request->razorpay_payment_id);
            try {
                $response = $api->payment->fetch($request->razorpay_payment_id)->capture(array('amount' => $payment['amount']));
                return $this->orderCreateCall($order_number, $shipping_charge, $tax, $subtotal, $this->discount, $this->grand_total, RAZORPAY, $request->razorpay_payment_id);
            } catch (\Exception $e) {
                return redirect()->back()->with('error', 'Something went wrong in razorpay.');
            }
        } else {
            return redirect()->back()->with('error', 'Payment Failed');
        }
    }

    /**
     * Enregistre la commande (en attente, montant recalculé depuis le panier) puis redirige
     * vers le moyen choisi : FedaPay, KKiaPay ou WhatsApp.
     */
    private function placeGatewayOrder(string $slug, $order_number, $shipping_charge, $tax, $subtotal)
    {
        $platform = PaymentPlatform::where('slug', $slug)->where('status', ACTIVE)->first();
        $gateway = $platform ? $this->paymentPlatformResolver->resolveService($platform->id) : null;
        if (!$gateway instanceof OrderPaymentGateway || !$gateway->isConfigured()) {
            return redirect()->back()->withInput()->with('error', __("Ce mode de paiement n'est pas disponible pour le moment. Choisissez un autre mode ou commandez via WhatsApp."));
        }

        $result = $this->orederCreate($order_number, $shipping_charge, $tax, $subtotal, $this->discount, $this->grand_total, self::ORDER_GATEWAYS[$slug], PAYMENT_PENDING);
        if (!$result['success']) {
            return redirect()->back()->with('error', __('Votre commande n’a pas pu être enregistrée.'));
        }
        session()->forget('Coupon_Id');
        Cart::destroy();

        try {
            return redirect()->away($gateway->initiate($result['order']));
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

    public function orderConfirmMail($order)
    {
        $ship = json_decode($order->shipping_address, true);
        $data['userName'] = $ship['name'] ?? null;
        $data['userEmail'] = $ship['email'] ?? null;
        $data['order'] = $order;
        $data['companyName'] = isset(allsetting()['app_title']) && !empty(allsetting()['app_title']) ? allsetting()['app_title'] : __('Company Name');
        $data['subject'] = __('Order Confirm Mail');
        $data['data'] = $order->Order_Number;
        $data['template'] = 'email.order-confirm';
        dispatch(new OrderConfirmMail($data))->onQueue('email-send');
    }

    public function paymentStatus($payment_method)
    {
        if ($payment_method == STRIPE || $payment_method == PAYPAL) {
            return PAYMENT_SUCCESS;
        }
        return PAYMENT_PENDING;
    }

    public function orederCreate($order_number, $shipping_charge, $tax, $subtotal, $discount, $grand_total, $payment_method, $payment_status, $txn = null)
    {
        $data = ['success' => false, 'data' => []];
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
        if ($order) {
            session()->put('Coupon_Id', null);
            session()->put('couponCode', null);
            session()->put('CouponAmount', 0);
            session()->put('order_id', $order->id);
            session()->put('checkout_number', $order->Order_Number);
            $content = Cart::content();
            foreach ($content as $item) {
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
            $data['success'] = true;
            $data['order'] = $order;
        }
        // mail
        $this->orderConfirmMail($order);
        return $data;
    }

    public function subQtyProduct($product_id, $qty)
    {
        $product = Product::whereId($product_id)->first();
        $new_qty = $product->Quantity - $qty;
        if ($new_qty < 1) {
            $nn_qty = 0;
        } else {
            $nn_qty = $new_qty;
        }
        $product->update([
            'Quantity' => $nn_qty,
        ]);
    }

    public function redirectStripePage()
    {
        $data['currencies'] = Currency::all();
        $data['paymentPlatforms'] = PaymentPlatform::all();
        return view('front.pages.checkout.stripe', $data);
    }

    public function createBillingAddress($request, $user_id)
    {
        return  Billing::create([
            'User_Id' => $user_id,
            'Name' => $request->billing_name,
            'Email' => $request->billing_email,
            'Street' => $request->billing_street_address,
            'State' => $request->billing_state,
            'Zipcode' => $request->billing_zipcode,
            'Country' => $request->billing_country,
        ]);
    }

    public function updateBillingAddress($request, $user_id)
    {
        $billing = Billing::where('User_Id', $user_id)->first();
        $billing->update([
            'Name' => $request->billing_name,
            'Email' => $request->billing_email,
            'Street' => $request->billing_street_address,
            'State' => $request->billing_state,
            'Zipcode' => $request->billing_zipcode,
            'Country' => $request->billing_country,
        ]);
        return $billing;
    }

    public function createShippingAddress($request, $user_id)
    {
        return Shipping::create([
            'User_Id' => $user_id,
            'Name' => $request->shipping_name,
            'Email' => $request->shipping_email,
            'Street' => $request->shipping_street_address,
            'State' => $request->shipping_state,
            'Zipcode' => $request->shipping_zipcode,
            'Country' => $request->shipping_country
        ]);
    }

    public function updateShippingAddress($request, $user_id)
    {
        $shipping = Shipping::where('User_Id', $user_id)->first();
        $shipping->update([
            'Name' => $request->shipping_name,
            'Email' => $request->shipping_email,
            'Street' => $request->shipping_street_address,
            'State' => $request->shipping_state,
            'Zipcode' => $request->shipping_zipcode,
            'Country' => $request->shipping_country
        ]);
        return $shipping;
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
