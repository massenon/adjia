<?php

namespace App\Services\Deploy\Controles;

use App\Models\PaymentPlatform;
use App\Services\Deploy\Controle;
use App\Services\Facturation\Parametres;
use App\Services\Stock\StockSettings;
use Illuminate\Support\Facades\DB;

/** Paiements, courrier, facturation, alertes, assistant IA. Seule la présence d'une clé est testée : jamais sa valeur. */
class ConfigurationControles extends Verification
{
    /** Valeurs d'exemple ou de développement du courrier, à remplacer en production. */
    private const HOTES_MAIL_FACTICES = ['', 'mailhog', 'localhost', '127.0.0.1', 'smtp.mailgun.org'];

    protected function groupe(): string
    {
        return 'Configuration';
    }

    public function controles(): array
    {
        return array_merge(
            $this->paiements(),
            $this->courrier(),
            $this->facturation(),
            [$this->alertesStock(), $this->ia()]
        );
    }

    /** @return Controle[] */
    private function paiements(): array
    {
        $fedapay = config('services.fedapay');
        $kkiapay = config('services.kkiapay');
        $resultats = [
            $this->passerelle('FedaPay', ['FEDAPAY_PUBLIC_KEY' => $fedapay['public_key'], 'FEDAPAY_SECRET_KEY' => $fedapay['secret_key'], 'FEDAPAY_WEBHOOK_SECRET' => $fedapay['webhook_secret']]),
            $this->passerelle('KKiaPay', ['KKIAPAY_PUBLIC_KEY' => $kkiapay['public_key'], 'KKIAPAY_PRIVATE_KEY' => $kkiapay['private_key'], 'KKIAPAY_SECRET' => $kkiapay['secret']]),
        ];
        if ($this->cle($fedapay['secret_key']) && $fedapay['environment'] !== 'live') {
            $resultats[] = $this->avertir('FedaPay en mode réel', 'FEDAPAY_ENV vaut « ' . $fedapay['environment'] . ' » : mettre live pour encaisser de vrais paiements.');
        }
        if ($this->cle($kkiapay['private_key']) && $kkiapay['sandbox']) {
            $resultats[] = $this->avertir('KKiaPay en mode réel', 'KKIAPAY_SANDBOX=true : mettre false pour encaisser de vrais paiements.');
        }

        $whatsapp = $this->table('settings') ? trim((string) DB::table('settings')->where('slug', 'whatsapp')->value('value')) : '';
        $plateformes = $this->table('payment_platforms') ? PaymentPlatform::where('status', 1)->pluck('slug')->all() : [];
        $resultats[] = $this->selon($whatsapp !== '' && in_array('whatsapp', $plateformes, true), Controle::AVERTISSEMENT, 'Commande par WhatsApp', 'Numéro renseigné et moyen actif.', 'Numéro WhatsApp vide ou moyen de paiement « whatsapp » inactif (php artisan adjia:deployer-donnees).');
        $resultats[] = $this->selon($plateformes !== [], Controle::BLOQUANT, 'Au moins un moyen de paiement actif', implode(', ', $plateformes), 'Aucun moyen de paiement actif : les clients ne pourraient pas commander.');

        return $resultats;
    }

    /** @param array<string, mixed> $cles nom de variable => valeur (la valeur n'est jamais affichée) */
    private function passerelle(string $nom, array $cles): Controle
    {
        $absentes = array_keys(array_filter($cles, function ($valeur) {
            return ! $this->cle($valeur);
        }));

        if (count($absentes) === count($cles)) {
            return $this->avertir('Passerelle ' . $nom, 'Non configurée : ' . implode(', ', $absentes) . ' (sans elle, ce moyen de paiement ne fonctionne pas).');
        }

        return $this->selon($absentes === [], Controle::AVERTISSEMENT, 'Passerelle ' . $nom, 'Clés renseignées.', 'Clé(s) manquante(s) : ' . implode(', ', $absentes) . '.');
    }

    /** @return Controle[] */
    private function courrier(): array
    {
        $mailer = (string) config('mail.default');
        $hote = strtolower(trim((string) config('mail.mailers.smtp.host')));
        $expediteur = trim((string) config('mail.from.address'));
        $expediteurValide = filter_var($expediteur, FILTER_VALIDATE_EMAIL) !== false && substr($expediteur, -12) !== '@example.com';
        $contact = $this->table('settings') ? trim((string) DB::table('settings')->where('slug', 'email')->value('value')) : '';

        $resultats = [];
        if (in_array($mailer, ['log', 'array'], true)) {
            $resultats[] = $this->avertir('Courrier sortant (MAIL_MAILER)', 'MAIL_MAILER=' . $mailer . ' : aucun e-mail ne partira vraiment.');
        } elseif ($mailer === 'smtp') {
            $resultats[] = $this->selon(! in_array($hote, self::HOTES_MAIL_FACTICES, true) && trim((string) config('mail.mailers.smtp.username')) !== '', Controle::AVERTISSEMENT, 'Courrier sortant (SMTP)', 'Serveur et identifiant renseignés.', 'MAIL_HOST ou MAIL_USERNAME vide ou valeur d\'exemple.');
        } else {
            $resultats[] = $this->ok('Courrier sortant', 'MAIL_MAILER=' . $mailer . '.');
        }
        $resultats[] = $this->selon($expediteurValide, Controle::AVERTISSEMENT, 'Adresse d\'expédition (MAIL_FROM_ADDRESS)', '', 'Adresse absente, invalide ou d\'exemple : les e-mails seraient classés en spam.');
        $resultats[] = $this->selon(filter_var($contact, FILTER_VALIDATE_EMAIL) !== false, Controle::AVERTISSEMENT, 'E-mail de contact du site', '', 'Réglage « email » absent ou invalide (Administration > Réglages généraux).');

        return $resultats;
    }

    /** @return Controle[] */
    private function facturation(): array
    {
        if (! $this->table('fact_parametres')) {
            return [$this->avertir('Facturation : paramètres société', 'Module non installé (table absente).')];
        }

        $parametres = (new Parametres())->tous();
        $resultats = [];
        foreach (['ifu' => 'IFU', 'rccm' => 'RCCM', 'mentions_legales' => 'Mentions légales'] as $cle => $libelle) {
            $resultats[] = $this->selon(trim($parametres[$cle]) !== '', Controle::AVERTISSEMENT, 'Facturation : ' . $libelle, '', 'Non renseigné (Administration > Facturation > Paramètres) : obligatoire sur les factures.');
        }

        return $resultats;
    }

    private function alertesStock(): Controle
    {
        if (! $this->table('stock_parametres')) {
            return $this->avertir('Destinataire des alertes de stock', 'Module non installé (table absente).');
        }
        $adresse = trim((new StockSettings())->get('alerte_destinataire'));

        return $this->selon(filter_var($adresse, FILTER_VALIDATE_EMAIL) !== false, Controle::AVERTISSEMENT, 'Destinataire des alertes de stock', '', 'Aucune adresse valide : sans elle, aucune alerte n\'est envoyée (Achats et stock > Réglages).');
    }

    private function ia(): Controle
    {
        return $this->cle(config('chat.anthropic.key'))
            ? $this->info('Assistant de chat : mode IA', 'Clé ANTHROPIC_API_KEY présente (le mode IA reste à activer dans les paramètres de l\'assistant).')
            : $this->info('Assistant de chat : mode IA', 'Facultatif : sans ANTHROPIC_API_KEY, l\'assistant répond uniquement avec sa base de connaissances.');
    }

    private function cle($valeur): bool
    {
        return trim((string) $valeur) !== '';
    }
}
