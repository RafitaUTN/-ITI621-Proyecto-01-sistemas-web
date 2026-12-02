<?php

namespace Database\Factories;

use App\Models\Seccion;
use App\Models\UnidadProductiva;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnidadProductiva>
 */
class UnidadProductivaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'seccion_id' => Seccion::factory(),
            'codigo' => fake()->unique()->bothify('UNI-####??'),
            'nombre' => 'Unidad '.fake()->numberBetween(1, 999),
            'superficie_sembrada' => '1.0000',
            'fecha_siembra' => fake()->date(),
            'estado' => 'activa',
        ];
    }
}
