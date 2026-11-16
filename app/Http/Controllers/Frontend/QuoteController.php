<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuoteRequest;
use App\Mail\DevisAccuseMail;
use App\Services\Crm\DevisService;
use App\Services\Emails\SafeMailer;
use App\Support\Emails\EmailBrand;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Demande de devis par la modale du site (POST /devis, réponse JSON). */
class QuoteController extends Controller
{
    public function store(QuoteRequest $request, DevisService $service, SafeMailer $mailer)
    {
        $message = __('Merci ! Votre demande de devis est bien enregistrée. Nous vous répondons rapidement.');

        // Champ piège anti-spam : un humain ne remplit jamais ce champ masqué (réponse identique, rien n'est enregistré).
        if ($request->filled('website')) {
            return response()->json(['message' => $message]);
        }

        $donnees = $request->safe()->only(['nom', 'telephone', 'email', 'service', 'produit', 'dimensions', 'message']);

        $fichier = null;
        if ($request->hasFile('fichier')) {
            $upload = $request->file('fichier');
            $extension = QuoteRequest::mimeReel($upload);
            $nom = Str::random(40) . '.' . $extension;
            Storage::disk('local')->putFileAs('devis', $upload, $nom);
            $fichier = [
                'chemin' => 'devis/' . $nom,
                'nom' => Str::limit(preg_replace('/[^\p{L}\p{N}._ -]/u', '', $upload->getClientOriginalName()) ?: 'fichier.' . $extension, 150, ''),
                'mime' => array_search($extension, QuoteRequest::TYPES_AUTORISES, true),
            ];
        }

        [$demande] = $service->enregistrer($donnees, $fichier);

        if (! empty($donnees['email'])) {
            $mailer->send($donnees['email'], new DevisAccuseMail($demande, $donnees['nom']));
        }

        return response()->json([
            'message' => $message,
            'whatsapp_url' => EmailBrand::current()->whatsappUrl($service->resume($donnees)),
        ]);
    }
}
