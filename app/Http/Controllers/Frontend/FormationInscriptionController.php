<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\FormationInscriptionRequest;
use App\Mail\FormationInscriptionMail;
use App\Models\Formation;
use App\Services\Crm\FormationInscriptionService;
use App\Services\Emails\SafeMailer;

class FormationInscriptionController extends Controller
{
    public function store(FormationInscriptionRequest $request, Formation $formation, FormationInscriptionService $service, SafeMailer $mailer)
    {
        abort_unless($formation->publie, 404);
        $retour = redirect()->to(route('formations.show', $formation->slug) . '#inscription');
        $message = __('Votre demande est bien enregistrée. Nous vous contactons rapidement pour confirmer la date et les modalités.');

        // Champ piège anti-spam : un humain ne remplit jamais ce champ masqué.
        if ($request->filled('website')) {
            return $retour->with('formation_inscription', $message);
        }

        [$inscription, $creee] = $service->inscrire($formation, [
            'nom' => $request->nom,
            'telephone' => $request->telephone,
            'email' => $request->email,
            'session_id' => $request->session_id,
            'message' => $request->message,
        ]);

        if ($creee) {
            $mailer->send($inscription->email, new FormationInscriptionMail($inscription->load('formation', 'session')));
        }

        return $retour->with('formation_inscription', $creee ? $message : __('Votre demande avait déjà été enregistrée : nous vous contactons très vite.'));
    }
}
