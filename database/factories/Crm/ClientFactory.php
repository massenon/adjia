<?php

namespace Database\Factories\Crm;

use App\Models\Crm\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClientFactory extends Factory
{
    protected $model = Client::class;

    public function definition()
    {
        return [
            'nom' => $this->faker->name(),
            'entreprise' => $this->faker->boolean(50) ? $this->faker->company() : null,
            // Numéros fictifs : préfixe « 000 » jamais attribué à un abonné réel.
            'telephone' => '+22900' . $this->faker->unique()->numerify('########'),
            'whatsapp' => null,
            'email' => $this->faker->unique()->userName() . '@exemple.test',
            'adresse' => $this->faker->streetAddress(),
            'ville' => $this->faker->randomElement(['Cotonou', 'Porto-Novo', 'Parakou', 'Abomey-Calavi', 'Bohicon']),
            'source' => $this->faker->randomElement(array_keys(Client::SOURCES)),
            'statut' => $this->faker->randomElement(array_keys(Client::STATUTS)),
            'etiquettes' => $this->faker->randomElements(['vip', 'devis', 'revendeur', 'entreprise', 'à rappeler'], $this->faker->numberBetween(0, 2)),
            'notes' => $this->faker->boolean(40) ? $this->faker->sentence() : null,
            'consentement_newsletter' => $this->faker->boolean(40),
        ];
    }
}
