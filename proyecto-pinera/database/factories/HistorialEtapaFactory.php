<?php

namespace Database\Factories;

use App\Models\EtapaProductiva;
use App\Models\HistorialEtapa;
use App\Models\UnidadProductiva;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HistorialEtapa>
 */
class HistorialEtapaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unidad_productiva_id' => UnidadProductiva::factory(),
            'etapa_productiva_id' => EtapaProductiva::factory(),
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => null,
            'observaciones' => null,
            'estado' => 'vigente',
        ];
    }
}
