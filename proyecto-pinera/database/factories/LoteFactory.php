<?php

namespace Database\Factories;

use App\Models\Finca;
use App\Models\Lote;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Lote> */
class LoteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'finca_id' => Finca::factory(),
            'codigo' => fake()->unique()->bothify('L-####??'),
            'nombre' => 'Lote '.fake()->numberBetween(1, 999),
            'area_total' => '20.0000',
            'estado' => 'activo',
        ];
    }
}
