<?php

namespace App\Services\Crm;

use App\Models\Crm\Client;
use App\Support\Crm\Csv;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export CSV des clients (UTF-8 avec BOM, séparateur « ; » pour Excel).
 */
class ClientCsvExporter
{
    private const ENTETES = [
        'Nom', 'Entreprise', 'Téléphone', 'WhatsApp', 'E-mail', 'Adresse', 'Ville', 'Source', 'Statut',
        'Étiquettes', 'Notes', 'Consentement newsletter', 'Responsable', 'Dernière interaction',
        'Valeur totale (FCFA)', 'Créé le',
    ];

    public function telecharger(Builder $requete, string $nomFichier): StreamedResponse
    {
        return response()->streamDownload(function () use ($requete) {
            $sortie = fopen('php://output', 'w');
            fwrite($sortie, "\xEF\xBB\xBF");
            $this->ligne($sortie, self::ENTETES);

            $requete->with('responsable:id,name')->chunk(500, function ($clients) use ($sortie) {
                foreach ($clients as $client) {
                    $this->ligne($sortie, $this->champs($client));
                }
            });
            fclose($sortie);
        }, $nomFichier, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function champs(Client $client): array
    {
        return [
            $client->nom,
            $client->entreprise,
            $client->telephone,
            $client->whatsapp,
            $client->email,
            $client->adresse,
            $client->ville,
            Client::SOURCES[$client->source] ?? $client->source,
            Client::STATUTS[$client->statut] ?? $client->statut,
            implode(', ', $client->etiquettes ?? []),
            $client->notes,
            $client->consentement_newsletter ? 'Oui' : 'Non',
            $client->responsable?->name,
            $client->derniere_interaction_at?->format('d/m/Y H:i'),
            $client->valeur_totale,
            $client->created_at?->format('d/m/Y H:i'),
        ];
    }

    private function ligne($sortie, array $cellules): void
    {
        fputcsv($sortie, array_map([Csv::class, 'cellule'], $cellules), Csv::SEPARATEUR);
    }
}
