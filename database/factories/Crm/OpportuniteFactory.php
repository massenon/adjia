<?php

namespace Database\Factories\Crm;

use App\Models\Crm\Client;
use App\Models\Crm\Opportunite;
use Illuminate\Database\Eloquent\Factories\Factory;

class OpportuniteFactory extends Factory
{
    protected $model = Opportunite::class;

    public function definition()
    {
        $etape = $this->faker->randomElement(array_keys(Opportunite::ETAPES));

        return [
            'client_id' => Client::factory(),
            'titre' => $this->faker->randomElement(['Devis climatisation', 'Commande groupée', 'Équipement bureau', 'Contrat maintenance']),
            'montant' => $this->faker->numberBetween(2, 400) * 5000,
            'etape' => $etape,
            'probabilite' => Opportunite::PROBABILITES[$etape],
            'date_cloture_prevue' => $this->faker->dateTimeBetween('now', '+60 days'),
            'cloture_le' => in_array($etape, ['gagne', 'perdu'], true) ? now()->subDays($this->faker->numberBetween(0, 20)) : null,
        ];
    }
}
