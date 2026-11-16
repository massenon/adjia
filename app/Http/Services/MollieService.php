<?php


namespace App\Http\Services;


use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Mollie\Api\MollieApiClient;

class MollieService
{
    public  $getway ;
    private $successUrl ;
    private $cancelUrl ;
    private $provider ;
    private $currency ;

    public function __construct($object)
    {
        if(isset($object['id'])){
            $this->cancelUrl = route('paymentCancel', $object['id']);
            $this->successUrl = route('paymentNotify', $object['id']);
        }

        $this->provider = $object['payment_method'];
        $this->currency = $object['currency'];

        $this->gateway = new MollieApiClient();;
        $this->gateway->setApiKey(config('legacy-gateways.mollie_key'));
    }
    public function makePayment($total){
        $data['success'] = false;
        $data['redirect_url'] = '';
        $data['payment_id'] = '';
        $data['message'] = '';
        try {
            $param = [
                "amount" => [
                    "currency" => $this->currency,
                    "value" => $total // You must send the correct number of decimals, thus we enforce the use of strings
                ],
                "description" => Auth::user()->name,
                "redirectUrl" => $this->successUrl,
            ];
            $payment = $this->gateway->payments->create($param);
            Log::info("payment");
            Log::info(json_encode($payment));


            if ($payment->status) {
                $data['redirect_url'] = $payment->getCheckoutUrl();
                $data['payment_id'] = $payment->id;
                $data['success'] = true;
            }
            Log::info(json_encode($data));
            return $data;
        } catch (\Exception $ex) {
             $data['message'] = $ex->getMessage();
             return $data;
        }
    }

    public function paymentConfirmation($payment_id)
    {

        $data['success'] = false;
        $data['data'] = null;

        $payment = $this->gateway->payments->get($payment_id);
        if ($payment->isPaid()) {
            $data['success'] = true;
            $data['data']['amount'] = $payment->amount->value;
            $data['data']['currency'] = $payment->amount->currency;
            $data['data']['payment_status'] =  'success' ;
            $data['data']['payment_method'] = MOLLIE;
            // Store in your local database that the transaction was paid successfully
        } elseif ($payment->isCanceled() || $payment->isExpired()) {
            $data['success'] = false;
            $data['data']['amount'] = $payment->amount->value;
            $data['data']['currency'] = $payment->amount->currency;
            $data['data']['payment_status'] =  'unpaid' ;
            $data['data']['payment_method'] = MOLLIE;
        }else{
            $data['success'] = false;
            $data['data']['amount'] = $payment->amount->value;
            $data['data']['currency'] = $payment->amount->currency;
            $data['data']['payment_status'] =  'unpaid' ;
            $data['data']['payment_method'] = MOLLIE;
        }


        return $data;
    }

}
