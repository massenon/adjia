<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Emails\EmailOptOutService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

/**
 * Désinscription des messages commerciaux. Le lien est signé ; la page demande une confirmation
 * (un simple GET, ouvert par un antivirus ou une prévisualisation, ne désinscrit personne).
 */
class EmailUnsubscribeController extends Controller
{
    public function __construct(private EmailOptOutService $optOuts)
    {
    }

    public function show(Request $request)
    {
        abort_if($this->email($request) === null, 404);

        return view('front.pages.emails.unsubscribe', $this->meta() + ['done' => false, 'action' => $request->fullUrl()]);
    }

    public function confirm(Request $request)
    {
        $email = $this->email($request);
        abort_if($email === null, 404);

        $this->optOuts->optOut($email);

        return view('front.pages.emails.unsubscribe', $this->meta() + ['done' => true, 'action' => null]);
    }

    private function email(Request $request): ?string
    {
        try {
            return Crypt::decryptString((string) $request->query('e'));
        } catch (DecryptException $e) {
            return null;
        }
    }

    private function meta(): array
    {
        return ['title' => __('Désinscription'), 'description' => '', 'keywords' => ''];
    }
}
