<?php

namespace App\Services\Crm;

use App\Models\Admin\Order;
use App\Models\Crm\Client;
use App\Models\Crm\Interaction;
use App\Models\Crm\Opportunite;
use App\Models\Crm\Relance;
use App\Models\User;
use App\Support\Crm\PhoneNumber;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Transforme les messages du formulaire de contact, les abonnés newsletter et les comptes inscrits en
 * clients CRM. Idempotent : clé = e-mail en minuscules, sinon téléphone au format international.
 * Ne produit que des compteurs, jamais de données personnelles.
 */
class ContactImporter
{
    private const MOTS_DEVIS = [
        'enseigne', 'troph', 'devis', 'prix', 'tarif', 'commande', 'commander', 'plaque', 'impression', 'imprimer',
        'banderole', 'affiche', 'flyer', 'panneau', 'gravure', 'medaille', 'badge', 'autocollant', 'sticker',
        'budget', 'combien', 'cout', 'catalogue', 'realisation',
    ];

    private const MOTS_SPAM = [
        'seo', 'backlink', 'backlinks', 'ranking', 'search engine', 'google rank', 'crypto', 'bitcoin', 'casino', 'viagra', 'cialis',
        'loan', 'forex', 'guest post', 'click here', 'make money', 'free traffic', 'porn', 'escort', 'lottery',
        'web traffic', 'increase your sales', 'cheap prices', 'promotion', 'jackpot',
    ];

    private array $c = [];

    public function __construct()
    {
        $this->reinitialiser();
    }

    private function reinitialiser(): void
    {
        $this->c = [
            'lus' => 0, 'crees' => 0, 'fusionnes' => 0, 'ignores_spam' => 0, 'ignores_sans_coordonnees' => 0,
            'deja_importes' => 0, 'interactions' => 0, 'opportunites' => 0, 'relances' => 0,
        ];
    }

    /** @return array<string,int> */
    public function importer(bool $simulation = false, ?int $limite = null): array
    {
        $this->reinitialiser();

        DB::beginTransaction();
        try {
            $this->importerMessages($limite);
            $this->importerAbonnes($limite);
            $this->importerUtilisateurs($limite);
            $simulation ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return $this->c;
    }

    // ---------- Heuristiques (publiques pour les tests) ----------

    private static function plat(string $texte): string
    {
        return mb_strtolower(Str::ascii($texte));
    }

    public static function estDemandeDevis(string $message): bool
    {
        $t = self::plat($message);
        foreach (self::MOTS_DEVIS as $mot) {
            if (preg_match('/\b' . preg_quote($mot, '/') . '/', $t)) {
                return true;
            }
        }

        return false;
    }

    public static function estSpam(string $message): bool
    {
        $t = self::plat($message);
        $liens = preg_match_all('~https?://|www\.|\b[a-z0-9-]+\.(?:com|net|org|info|biz|ru|xyz|top|click|shop)/~i', $t);
        if ($liens >= 2) {
            return true;
        }
        if ($liens === 1 && ! self::estDemandeDevis($message)) {
            return true;
        }
        foreach (self::MOTS_SPAM as $mot) {
            if (preg_match('/\b' . preg_quote($mot, '/') . '\b/', $t)) {
                return true;
            }
        }
        // Texte majoritairement non latin (cyrillique, chinois, arabe...) : publicité automatique.
        $lettres = preg_match_all('/\p{L}/u', $message);
        if ($lettres >= 10 && preg_match_all('/\p{Latin}/u', $message) / $lettres < 0.5) {
            return true;
        }

        return false;
    }

    /** Numéro au format international ; un numéro local béninois (8 ou 10 chiffres) reçoit +229. */
    public static function normaliserTelephone(?string $valeur): ?string
    {
        $n = PhoneNumber::normalize($valeur);
        if ($n === null || $n === '+') {
            return null;
        }
        if (str_starts_with($n, '+')) {
            return $n;
        }
        if (str_starts_with($n, '229') && strlen($n) >= 11) {
            return '+' . $n;
        }
        if (in_array(strlen($n), [8, 10], true)) {
            return '+229' . $n;
        }

        return strlen($n) >= 9 ? '+' . $n : null;
    }

    public static function normaliserEmail(?string $valeur): ?string
    {
        $e = mb_strtolower(trim((string) $valeur));

        return filter_var($e, FILTER_VALIDATE_EMAIL) ? $e : null;
    }

    public static function titreDepuisMessage(string $message): string
    {
        $propre = trim(preg_replace('/\s+/u', ' ', strip_tags($message)));
        $phrase = preg_split('/(?<=[.!?])\s/u', $propre)[0] ?? $propre;

        return 'Demande de devis : ' . self::tronquer($phrase, 100);
    }

    public static function tronquer(string $texte, int $max): string
    {
        $texte = trim(preg_replace('/\s+/u', ' ', $texte));
        if (mb_strlen($texte) <= $max) {
            return $texte;
        }
        $coupe = mb_substr($texte, 0, $max);
        $espace = mb_strrpos($coupe, ' ');
        if ($espace !== false && $espace > $max * 0.6) {
            $coupe = mb_substr($coupe, 0, $espace);
        }

        return rtrim($coupe, " ,;:.-") . '…';
    }

    // ---------- Sources ----------

    private function importerMessages(?int $limite): void
    {
        $requete = DB::table('contactuses')->orderBy('id');
        if ($limite) {
            $requete->limit($limite);
        }

        foreach ($requete->get() as $m) {
            $this->c['lus']++;
            $marqueur = 'Formulaire de contact n°' . $m->id;
            $message = trim((string) $m->Message);

            if (Interaction::where('resume', 'like', $marqueur . ' :%')->exists()) {
                $this->c['deja_importes']++;
                continue;
            }
            if ($message === '' || self::estSpam($message)) {
                $this->c['ignores_spam']++;
                continue;
            }
            $email = self::normaliserEmail($m->Email);
            $tel = self::normaliserTelephone($m->ContactNumber);
            if ($email === null && $tel === null) {
                $this->c['ignores_sans_coordonnees']++;
                continue;
            }

            $date = $m->created_at ? Carbon::parse($m->created_at) : now();
            $nom = trim(trim((string) $m->FirstName) . ' ' . trim((string) $m->LastName));
            $client = $this->trouverOuCreer($email, $tel, $nom, 'prospect', ['contact'], false);

            Interaction::create([
                'client_id' => $client->id,
                'type' => $email ? 'email' : 'note',
                'resume' => $marqueur . ' : ' . self::tronquer($message, 300),
                'date_interaction' => $date,
            ]);
            $this->c['interactions']++;
            if ($client->derniere_interaction_at === null || $date->gt($client->derniere_interaction_at)) {
                $client->forceFill(['derniere_interaction_at' => $date])->save();
            }

            if (self::estDemandeDevis($message)) {
                $this->creerOpportunite($client, $message, $date);
            }
        }
    }

    private function creerOpportunite(Client $client, string $message, Carbon $date): void
    {
        $o = Opportunite::create([
            'client_id' => $client->id, 'titre' => self::titreDepuisMessage($message), 'montant' => 0,
            'etape' => 'nouveau', 'probabilite' => Opportunite::PROBABILITES['nouveau'],
        ]);
        $this->c['opportunites']++;

        Relance::create([
            'client_id' => $client->id, 'opportunite_id' => $o->id,
            'canal' => ($client->telephone || $client->whatsapp) ? 'whatsapp' : 'email',
            'echeance' => now()->addDay()->setTime(9, 0), 'statut' => 'a_faire',
            'message' => 'Bonjour ' . $client->nom . ', c\'est ADJIA Company. Nous avons bien reçu votre demande de devis du '
                . $date->format('d/m/Y') . '. Pouvez-vous nous préciser les quantités, dimensions et la date souhaitée afin de vous envoyer une proposition chiffrée en FCFA ?',
        ]);
        $this->c['relances']++;
    }

    private function importerAbonnes(?int $limite): void
    {
        $requete = DB::table('subscribes')->orderBy('id');
        if ($limite) {
            $requete->limit($limite);
        }
        foreach ($requete->get() as $a) {
            $this->c['lus']++;
            $email = self::normaliserEmail($a->Subscribe);
            if ($email === null) {
                $this->c['ignores_sans_coordonnees']++;
                continue;
            }
            $client = $this->trouverOuCreer($email, null, '', 'prospect', ['newsletter'], true);
            if (! $client->consentement_newsletter) {
                $client->forceFill(['consentement_newsletter' => true])->save();
            }
        }
    }

    private function importerUtilisateurs(?int $limite): void
    {
        $requete = User::where('is_admin', 0)->orderBy('id');
        if ($limite) {
            $requete->limit($limite);
        }
        foreach ($requete->get() as $u) {
            $this->c['lus']++;
            $email = self::normaliserEmail($u->email);
            $tel = self::normaliserTelephone($u->Number);
            if ($email === null && $tel === null) {
                $this->c['ignores_sans_coordonnees']++;
                continue;
            }
            $actif = Order::where('User_Id', $u->id)->exists();
            $client = $this->trouverOuCreer($email, $tel, (string) $u->name, $actif ? 'actif' : 'prospect', ['inscription'], false);
            if ($client->user_id === null) {
                $client->forceFill(['user_id' => $u->id])->save();
            }
        }
    }

    // ---------- Fusion ----------

    private function trouverOuCreer(?string $email, ?string $tel, string $nom, string $statut, array $etiquettes, bool $consentement): Client
    {
        $client = null;
        if ($email !== null) {
            $client = Client::withTrashed()->where('email', $email)->first();
        }
        if ($client === null && $tel !== null) {
            $client = Client::withTrashed()->where(fn ($q) => $q->where('telephone', $tel)->orWhere('whatsapp', $tel))->first();
        }

        if ($client === null) {
            $this->c['crees']++;

            return Client::create([
                'nom' => $nom !== '' ? $nom : ($email ? Str::before($email, '@') : $tel),
                'email' => $email, 'telephone' => $tel,
                'source' => 'site', 'statut' => $statut,
                'etiquettes' => $etiquettes,
                'consentement_newsletter' => $consentement,
            ]);
        }

        $this->c['fusionnes']++;
        $maj = [];
        $nomAuto = $client->nom === Str::before((string) $client->email, '@') || $client->nom === $client->telephone;
        if ($nom !== '' && $nomAuto) {
            $maj['nom'] = $nom;
        }
        if ($client->email === null && $email !== null) {
            $maj['email'] = $email;
        }
        if ($client->telephone === null && $tel !== null) {
            $maj['telephone'] = $tel;
        }
        if ($statut === 'actif' && in_array($client->statut, ['prospect', 'inactif'], true)) {
            $maj['statut'] = 'actif';
        }
        $tags = array_values(array_unique(array_merge($client->etiquettes ?? [], $etiquettes)));
        if ($tags !== ($client->etiquettes ?? [])) {
            $maj['etiquettes'] = $tags;
        }
        if ($maj) {
            $client->forceFill($maj)->save();
        }

        return $client;
    }
}
