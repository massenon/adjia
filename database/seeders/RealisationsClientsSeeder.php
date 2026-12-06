<?php

namespace Database\Seeders;

use App\Models\Realisation;
use Illuminate\Database\Seeder;

/**
 * Renseigne le nom du client sur les réalisations dont l'enseigne, la plaque ou le trophée porte un nom lisible à l'image
 * (section « Ils nous ont fait confiance » de l'accueil et de /nos-realisations).
 * Noms d'entreprises, de commerces et d'événements uniquement : jamais les noms de personnes gravés sur les trophées,
 * jamais de citation inventée. Ne remplit que les champs vides : un nom saisi dans l'administration n'est jamais écrasé.
 * Retirer un client de la vitrine : vider son champ « Nom du client » dans l'administration.
 */
class RealisationsClientsSeeder extends Seeder
{
    /** Numéro de la vidéo (atelier-adjia-realisation-NN) => nom lu sur l'enseigne, la plaque ou le trophée. */
    public const CLIENTS = [
        1 => 'Urban Technology',
        2 => 'Imane Délices',
        3 => 'New Horizon',
        4 => 'Queens Beauty',
        6 => 'Koïnonia',
        7 => 'Booda Company',
        8 => 'Gbelidji Consulting',
        9 => 'Urban Technology',
        11 => "Kim'Ola Mode",
        12 => 'Resto Canne à Sucre',
        16 => 'Lys Coaching',
        17 => 'Lys Coaching',
        20 => 'AjeTEC Bohicon',
        21 => 'Ets Baraka Global',
        29 => 'Queens Beauty',
        32 => "Esther's Fashion",
        33 => 'PRIMAC',
        34 => 'Flore2Hans',
        35 => 'HLAB Hydro Laboratoire',
        37 => 'Lickotech',
        38 => 'Eloria Mode',
        43 => 'HLAB Hydro Laboratoire',
        45 => 'Perfume House by Abeke 229',
        46 => 'Fusion Studio',
    ];

    public function run(): void
    {
        foreach (self::CLIENTS as $numero => $nom) {
            Realisation::where('fichier', 'like', sprintf('%%atelier-adjia-realisation-%02d.mp4', $numero))
                ->where(fn ($q) => $q->whereNull('client_nom')->orWhere('client_nom', ''))
                ->update(['client_nom' => $nom]);
        }
    }
}
