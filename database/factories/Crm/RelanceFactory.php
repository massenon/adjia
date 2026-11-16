<?php

namespace Database\Factories\Crm;

use App\Models\Crm\Client;
use App\Models\Crm\Relance;
use Illuminate\Database\Eloquent\Factories\Factory;

class RelanceFactory extends Factory
{
    protected $model = Relance::class;

    public function definition()
    {
        return [
            'client_id' => Client::factory(),
            'canal' => $this->faker->randomElement(array_keys(Relance::CANAUX)),
            'echeance' => $this->faker->dateTimeBetween('-5 days', '+10 days'),
            'statut' => 'a_faire',
            'message' => null,
        ];
    }
}
