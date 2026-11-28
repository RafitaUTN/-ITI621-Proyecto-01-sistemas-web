<?php

namespace Database\Seeders;

use App\Models\Finca;
use App\Models\Lote;
use Illuminate\Database\Seeder;

class LoteSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $finca = Finca::where('codigo', 'FIN-001')
            ->where('estado', 'activa')
            ->firstOrFail();

        Lote::withTrashed()->firstOrCreate(
            [
                'finca_id' => $finca->id,
                'codigo' => 'LOT-001',
            ],
            [
                'nombre' => 'Lote Norte',
                'area_total' => '30.0000',
                'estado' => 'activo',
            ]
        );

        Lote::withTrashed()->firstOrCreate(
            [
                'finca_id' => $finca->id,
                'codigo' => 'LOT-002',
            ],
            [
                'nombre' => 'Lote Sur',
                'area_total' => '40.0000',
                'estado' => 'activo',
            ]
        );
    }
}
