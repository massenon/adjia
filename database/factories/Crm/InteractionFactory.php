<?php

namespace Database\Factories\Crm;

use App\Models\Crm\Client;
use App\Models\Crm\Interaction;
use Illuminate\Database\Eloquent\Factories\Factory;

class InteractionFactory extends Factory
{
    protected $model = Interaction::class;

    public function definition()
    {
        return [
            'client_id' => Client::factory(),
            'type' => $this->faker->randomElement(array_keys(Interaction::TYPES)),
            'resume' => $this->faker->sentence(),
            'date_interaction' => $this->faker->dateTimeBetween('-60 days', 'now'),
        ];
    }
}
