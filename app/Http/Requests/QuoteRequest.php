<?php

namespace App\Http\Requests;

use App\Support\Quote\QuoteServices;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class QuoteRequest extends FormRequest
{
    /** Type MIME réel (détecté par finfo, jamais celui déclaré par le navigateur) => extension stockée. */
    public const TYPES_AUTORISES = [
        'application/pdf' => 'pdf',
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/svg+xml' => 'svg',
    ];

    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'nom' => 'required|string|max:120',
            'telephone' => ['required', 'string', 'max:40', 'regex:/^\+?[0-9().\s-]{8,}$/'],
            'email' => 'nullable|email|max:190',
            'service' => ['required', Rule::in(array_keys(QuoteServices::options()))],
            'produit' => 'nullable|string|max:190',
            'dimensions' => 'nullable|string|max:190',
            'message' => 'nullable|string|max:2000',
            'consentement' => 'accepted',
            'fichier' => ['nullable', 'file', 'max:5120', function ($attribute, $value, $fail) {
                if (! $value instanceof UploadedFile || self::mimeReel($value) === null) {
                    $fail('Le fichier doit être un PDF, un PNG, un JPG ou un SVG valide (5 Mo maximum).');
                }
            }],
        ];
    }

    /** Extension sûre correspondant au contenu réel du fichier, ou null s'il est refusé. */
    public static function mimeReel(UploadedFile $fichier): ?string
    {
        $chemin = $fichier->getRealPath();
        if (! $chemin) {
            return null;
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($chemin);
        $contenu = null;
        // Un SVG est du texte : finfo répond volontiers text/xml ou text/plain ; on vérifie alors le contenu.
        if (in_array($mime, ['text/xml', 'text/plain', 'image/svg+xml', 'application/xml'], true)) {
            $contenu = (string) file_get_contents($chemin, false, null, 0, 1024 * 1024);
            if (! preg_match('/<svg[\s>]/i', $contenu) || preg_match('/<script|<foreignObject|\son[a-z]+\s*=|javascript:|<!ENTITY|<iframe/i', $contenu)) {
                return null;
            }
            $mime = 'image/svg+xml';
        }
        $extension = self::TYPES_AUTORISES[$mime] ?? null;
        if ($extension === null) {
            return null;
        }
        // L'extension annoncée doit être cohérente avec le contenu.
        $annoncee = strtolower($fichier->getClientOriginalExtension());
        $acceptees = $extension === 'jpg' ? ['jpg', 'jpeg'] : [$extension];

        return in_array($annoncee, $acceptees, true) ? $extension : null;
    }

    public function attributes()
    {
        return ['nom' => 'nom', 'telephone' => 'téléphone', 'email' => 'e-mail', 'service' => 'service', 'fichier' => 'fichier', 'consentement' => 'consentement', 'message' => 'message'];
    }

    public function messages()
    {
        return [
            'required' => 'Ce champ est obligatoire.',
            'email' => 'Veuillez saisir une adresse e-mail valide.',
            'max' => 'Ce champ est trop long.',
            'fichier.max' => 'Le fichier dépasse 5 Mo.',
            'fichier.file' => 'Le fichier n’a pas pu être envoyé.',
            'telephone.regex' => 'Veuillez saisir un numéro valide (chiffres, espaces et + uniquement).',
            'service.in' => 'Veuillez choisir un service dans la liste.',
            'consentement.accepted' => 'Merci d’accepter que nous utilisions vos informations pour répondre à votre demande.',
        ];
    }
}
