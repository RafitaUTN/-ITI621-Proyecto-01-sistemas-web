<?php

namespace Database\Factories;

use App\Models\Finca;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Finca> */
class FincaFactory extends Factory
{
    public function definition(): array
    {
        return ['nombre' => fake()->company(), 'codigo' => fake()->unique()->bothify('F-####??'), 'ubicacion' => fake()->city(), 'area_total' => '100.0000', 'estado' => 'activa'];
    }
}
