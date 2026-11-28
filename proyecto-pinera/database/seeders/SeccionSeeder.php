<?php

namespace Database\Seeders;

use App\Models\Finca;
use App\Models\Lote;
use App\Models\Seccion;
use Illuminate\Database\Seeder;

class SeccionSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $finca = Finca::where('codigo', 'FIN-001')
            ->firstOrFail();

        $lote = Lote::where('finca_id', $finca->id)
            ->where('codigo', 'LOT-001')
            ->firstOrFail();

        Seccion::withTrashed()->firstOrCreate(
            [
                'lote_id' => $lote->id,
                'codigo' => 'SEC-001',
            ],
            [
                'nombre' => 'Seccion Norte',
                'area_total' => '10.0000',
                'estado' => 'activa',
            ]
        );

        Seccion::withTrashed()->firstOrCreate(
            [
                'lote_id' => $lote->id,
                'codigo' => 'SEC-002',
            ],
            [
                'nombre' => 'Seccion Sur',
                'area_total' => '15.0000',
                'estado' => 'activa',
            ]
        );
    }
}
