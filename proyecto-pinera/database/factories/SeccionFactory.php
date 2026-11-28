<?php

namespace Database\Factories;

use App\Models\Lote;
use App\Models\Seccion;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Seccion> */
class SeccionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'lote_id' => Lote::factory(),
            'codigo' => fake()->unique()->bothify('SEC-####??'),
            'nombre' => 'Seccion '.fake()->numberBetween(1, 999),
            'area_total' => '5.0000',
            'estado' => 'activa',
        ];
    }
}
