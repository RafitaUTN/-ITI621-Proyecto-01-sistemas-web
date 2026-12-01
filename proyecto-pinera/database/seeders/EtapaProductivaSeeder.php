<?php

namespace Database\Seeders;

use App\Models\EtapaProductiva;
use Illuminate\Database\Seeder;

class EtapaProductivaSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $etapas = [
            ['codigo' => 'PREPARACION_TERRENO', 'nombre' => 'Preparación del terreno', 'orden' => 1],
            ['codigo' => 'SIEMBRA', 'nombre' => 'Siembra', 'orden' => 2],
            ['codigo' => 'DESARROLLO_VEGETATIVO', 'nombre' => 'Desarrollo vegetativo', 'orden' => 3],
            ['codigo' => 'INDUCCION_FLORAL', 'nombre' => 'Inducción floral', 'orden' => 4],
            ['codigo' => 'FLORACION', 'nombre' => 'Floración', 'orden' => 5],
            ['codigo' => 'DESARROLLO_FRUTO', 'nombre' => 'Desarrollo del fruto', 'orden' => 6],
            ['codigo' => 'MADURACION', 'nombre' => 'Maduración', 'orden' => 7],
            ['codigo' => 'COSECHA', 'nombre' => 'Cosecha', 'orden' => 8],
            ['codigo' => 'RENOVACION_NUEVO_CICLO', 'nombre' => 'Renovación o preparación para un nuevo ciclo', 'orden' => 9],
        ];

        foreach ($etapas as $etapa) {
            EtapaProductiva::firstOrCreate(
                ['codigo' => $etapa['codigo']],
                [...$etapa, 'descripcion' => null, 'estado' => 'activa']
            );
        }
    }
}
