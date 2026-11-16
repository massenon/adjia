<?php

namespace App\Services\Crm;

use App\Http\Requests\Crm\ClientRequest;
use App\Models\Crm\Client;
use App\Support\Crm\Csv;
use App\Support\Crm\MessagesValidation;
use App\Support\Crm\PhoneNumber;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Import CSV des clients : validation ligne par ligne, doublons (téléphone / e-mail), rapport.
 * Le numéro de ligne rapporté est le rang de l'enregistrement dans le fichier (en-tête = ligne 1).
 */
class ClientCsvImporter
{
    /**
     * @return array{total:int,crees:int,ignores:array,erreurs:array,annule:bool}
     */
    public function importer(UploadedFile $fichier, ?int $responsableId, bool $toutAnnuler = false): array
    {
        $lignes = $this->lire($fichier);

        $existants = $this->existants($lignes);
        $vusTelephones = $vusEmails = [];
        $aCreer = $ignores = $erreurs = [];

        foreach ($lignes as $numero => $donnees) {
            $donnees['source'] = $this->cleListe($donnees['source'], Client::SOURCES) ?? $donnees['source'];
            $donnees['statut'] = $this->cleListe($donnees['statut'], Client::STATUTS) ?? $donnees['statut'];

            $validateur = Validator::make($donnees, ClientRequest::regles(null, false), MessagesValidation::messages(), MessagesValidation::attributs());
            if ($validateur->fails()) {
                $erreurs[] = ['ligne' => $numero, 'messages' => $validateur->errors()->all()];
                continue;
            }

            $raison = $this->doublon($donnees, $existants, $vusTelephones, $vusEmails);
            if ($raison !== null) {
                $ignores[] = ['ligne' => $numero, 'raison' => $raison];
                continue;
            }

            if ($donnees['telephone']) {
                $vusTelephones[$donnees['telephone']] = true;
            }
            if ($donnees['email']) {
                $vusEmails[$donnees['email']] = true;
            }
            $aCreer[] = $donnees + ['responsable_id' => $responsableId];
        }

        $annule = $toutAnnuler && $erreurs !== [];
        if (! $annule) {
            DB::transaction(function () use ($aCreer) {
                foreach ($aCreer as $donnees) {
                    Client::create($donnees);
                }
            });
        }

        return [
            'total' => count($lignes),
            'crees' => $annule ? 0 : count($aCreer),
            'ignores' => $ignores,
            'erreurs' => $erreurs,
            'annule' => $annule,
        ];
    }

    /** Contenu du fichier -> [numéro de ligne => champs normalisés]. Les lignes vides sont écartées. */
    private function lire(UploadedFile $fichier): array
    {
        $contenu = (string) file_get_contents($fichier->getRealPath());
        $contenu = preg_replace('/^\xEF\xBB\xBF/', '', $contenu);
        if (! mb_check_encoding($contenu, 'UTF-8')) {
            $contenu = mb_convert_encoding($contenu, 'UTF-8', 'Windows-1252');
        }

        $premiere = strtok($contenu, "\n") ?: '';
        $separateur = collect([';', ',', "\t"])->sortByDesc(fn ($s) => substr_count($premiere, $s))->first();

        $flux = fopen('php://temp', 'r+');
        fwrite($flux, $contenu);
        rewind($flux);

        $entetes = fgetcsv($flux, 0, $separateur);
        $carte = $this->carteEntetes($entetes ?: []);
        if (! in_array('nom', $carte, true)) {
            throw ValidationException::withMessages(['fichier' => 'La colonne « Nom » est introuvable : utilisez le modèle CSV téléchargeable.']);
        }

        $lignes = [];
        $numero = 1;
        while (($cellules = fgetcsv($flux, 0, $separateur)) !== false) {
            $numero++;
            if (count(array_filter($cellules, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }
            if (count($lignes) >= config('crm.import.lignes_max')) {
                throw ValidationException::withMessages(['fichier' => 'Le fichier dépasse ' . config('crm.import.lignes_max') . ' lignes : découpez-le en plusieurs imports.']);
            }
            $lignes[$numero] = $this->normaliser($cellules, $carte);
        }
        fclose($flux);

        return $lignes;
    }

    /** Position de colonne => champ du modèle. */
    private function carteEntetes(array $entetes): array
    {
        $parCle = [];
        foreach (Csv::COLONNES_IMPORT as $champ => $libelle) {
            $parCle[Csv::cle($libelle)] = $champ;
            $parCle[Csv::cle($champ)] = $champ;
        }

        $carte = [];
        foreach ($entetes as $position => $entete) {
            $champ = $parCle[Csv::cle((string) $entete)] ?? null;
            if ($champ !== null && ! in_array($champ, $carte, true)) {
                $carte[$position] = $champ;
            }
        }

        return $carte;
    }

    private function normaliser(array $cellules, array $carte): array
    {
        $donnees = array_fill_keys(array_keys(Csv::COLONNES_IMPORT), null);
        foreach ($carte as $position => $champ) {
            $valeur = trim((string) ($cellules[$position] ?? ''));
            $donnees[$champ] = $valeur === '' ? null : $valeur;
        }

        $donnees['telephone'] = PhoneNumber::normalize($donnees['telephone']);
        $donnees['whatsapp'] = PhoneNumber::normalize($donnees['whatsapp']);
        $donnees['email'] = $donnees['email'] === null ? null : mb_strtolower($donnees['email']);
        $donnees['etiquettes'] = ClientRequest::etiquettes(preg_split('/[,|]/', (string) $donnees['etiquettes']));
        $donnees['source'] = $donnees['source'] ?? 'autre';
        $donnees['statut'] = $donnees['statut'] ?? 'prospect';
        $donnees['consentement_newsletter'] = in_array(Csv::cle((string) $donnees['consentement_newsletter']), ['oui', '1', 'true', 'o', 'yes'], true);

        return $donnees;
    }

    /** Accepte la clé (« devis_envoye ») ou le libellé (« Devis envoyé ») d'une liste. */
    private function cleListe(?string $valeur, array $liste): ?string
    {
        if ($valeur === null) {
            return null;
        }
        foreach ($liste as $cle => $libelle) {
            if (Csv::cle($valeur) === Csv::cle($cle) || Csv::cle($valeur) === Csv::cle($libelle)) {
                return $cle;
            }
        }

        return null;
    }

    /** Téléphones et e-mails du fichier déjà présents en base (requêtes groupées). */
    private function existants(array $lignes): array
    {
        $existants = ['telephones' => [], 'emails' => []];
        foreach (['telephone' => 'telephones', 'email' => 'emails'] as $colonne => $cle) {
            $valeurs = array_values(array_unique(array_filter(array_column($lignes, $colonne))));
            foreach (array_chunk($valeurs, 500) as $lot) {
                foreach (Client::whereIn($colonne, $lot)->pluck($colonne) as $valeur) {
                    $existants[$cle][$valeur] = true;
                }
            }
        }

        return $existants;
    }

    private function doublon(array $donnees, array $existants, array $vusTelephones, array $vusEmails): ?string
    {
        $telephone = $donnees['telephone'];
        $email = $donnees['email'];

        if ($telephone && isset($existants['telephones'][$telephone])) {
            return 'Doublon : téléphone déjà enregistré';
        }
        if ($email && isset($existants['emails'][$email])) {
            return 'Doublon : e-mail déjà enregistré';
        }
        if ($telephone && isset($vusTelephones[$telephone])) {
            return 'Doublon dans le fichier : téléphone répété';
        }
        if ($email && isset($vusEmails[$email])) {
            return 'Doublon dans le fichier : e-mail répété';
        }

        return null;
    }
}
