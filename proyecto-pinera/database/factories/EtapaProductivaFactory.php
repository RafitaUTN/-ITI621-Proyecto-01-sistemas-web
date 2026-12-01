<?php

namespace Database\Factories;

use App\Models\EtapaProductiva;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EtapaProductiva>
 */
class EtapaProductivaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'codigo' => fake()->unique()->bothify('ETP-####??'),
            'nombre' => fake()->unique()->words(3, true),
            'descripcion' => fake()->optional()->sentence(),
            'orden' => fake()->unique()->numberBetween(1, 65000),
            'estado' => 'activa',
        ];
    }
}
