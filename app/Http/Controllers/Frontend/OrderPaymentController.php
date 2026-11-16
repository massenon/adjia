<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Services\FedapayService;
use App\Http\Services\KkiapayService;
use App\Http\Services\Payments\PaymentConfirmation;
use App\Models\Admin\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Retours navigateur des paiements FedaPay et KKiaPay. Seul le propriétaire de la commande (compte ou session invité)
 * y accède, et le statut « payé » ne vient que de la relecture de la transaction chez le prestataire.
 */
class OrderPaymentController extends Controller
{
    private $confirmation;

    public function __construct(PaymentConfirmation $confirmation)
    {
        $this->confirmation = $confirmation;
    }

    public function fedapayReturn(Order $order, FedapayService $fedapay)
    {
        $this->ownedOrder($order, FEDAPAY);
        if (!$order->isPaid()) {
            $transaction = $fedapay->fetch((string) $order->txn);
            if ($transaction) {
                $this->confirmation->confirm($order, FEDAPAY, $transaction);
            }
        }

        return $this->outcome($order->fresh());
    }

    public function kkiapayPage(Order $order, KkiapayService $kkiapay)
    {
        $this->ownedOrder($order, KKIAPAY);
        if ($order->isPaid()) {
            return $this->outcome($order);
        }
        abort_unless($kkiapay->isConfigured(), 404);

        return view('front.pages.checkout.kkiapay', [
            'title' => __('Paiement KKiaPay'),
            'description' => '',
            'keywords' => '',
            'order' => $order,
            'amount' => $order->payableAmount(),
            'publicKey' => config('services.kkiapay.public_key'),
            'sandbox' => $kkiapay->isSandbox(),
        ]);
    }

    public function kkiapayVerify(Request $request, Order $order, KkiapayService $kkiapay)
    {
        $this->ownedOrder($order, KKIAPAY);
        $data = $request->validate(['transactionId' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9_\-]+$/']]);

        $transaction = $kkiapay->fetch($data['transactionId']);
        if ($transaction) {
            $this->confirmation->confirm($order, KKIAPAY, $transaction);
        }
        $paid = $order->fresh()->isPaid();

        return response()->json(['success' => $paid, 'redirect' => route($paid ? 'checkout.thankyou_page' : 'front')]);
    }

    /**
     * Propriétaire = client connecté auteur de la commande, ou invité dont la session a enregistré cette commande.
     *
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException
     */
    private function ownedOrder(Order $order, string $method): void
    {
        $member = Auth::check() && (int) $order->User_Id === (int) Auth::id();
        $guest = $order->User_Id === null && in_array($order->Order_Number, session('guest_orders', []), true);
        abort_unless(($member || $guest) && $order->Payment_Method === $method, 404);
    }

    private function outcome(Order $order)
    {
        if ($order->isPaid()) {
            return redirect()->route('checkout.thankyou_page')->with('success', __('Paiement confirmé, merci !'));
        }

        return redirect()->route('front')->with('error', __('Votre paiement n’est pas encore confirmé. Votre commande :number reste en attente ; contactez-nous si vous avez été débité.', ['number' => $order->Order_Number]));
    }
}
