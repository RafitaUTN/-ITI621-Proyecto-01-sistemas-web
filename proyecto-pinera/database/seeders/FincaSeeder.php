<?php

namespace Database\Seeders;

use App\Models\Finca;
use Illuminate\Database\Seeder;

class FincaSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }
        Finca::withTrashed()->firstOrCreate(['codigo' => 'FIN-001'], ['nombre' => 'Finca demostración', 'ubicacion' => 'Costa Rica', 'area_total' => '100.0000', 'estado' => 'activa']);
    }
}
