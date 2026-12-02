<?php

namespace Database\Seeders;

use App\Models\EtapaProductiva;
use App\Models\Finca;
use App\Models\HistorialEtapa;
use App\Models\Lote;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class F4DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $this->call(EtapaProductivaSeeder::class);

        DB::transaction(function (): void {
            $finca = Finca::updateOrCreate(
                ['codigo' => 'FIN-F4-DEMO'],
                ['nombre' => 'Finca demostración F4', 'ubicacion' => 'Costa Rica', 'area_total' => '12.0000', 'estado' => 'activa']
            );
            $lote = Lote::updateOrCreate(
                ['finca_id' => $finca->id, 'codigo' => 'LOT-F4-DEMO'],
                ['nombre' => 'Lote demostración F4', 'area_total' => '12.0000', 'estado' => 'activo']
            );
            $seccion = Seccion::updateOrCreate(
                ['lote_id' => $lote->id, 'codigo' => 'SEC-F4-DEMO'],
                [
                    'nombre' => 'Sección demostración F4',
                    'area_total' => '12.0000',
                    'area_sin_preparar' => '2.0000',
                    'area_preparada' => '0.0000',
                    'area_sembrada' => '10.0000',
                    'estado' => 'activa',
                ]
            );

            $unidades = collect([
                ['codigo' => 'UNI-F4-A', 'nombre' => 'Unidad F4 A', 'superficie_sembrada' => '2.0000'],
                ['codigo' => 'UNI-F4-B', 'nombre' => 'Unidad F4 B', 'superficie_sembrada' => '2.0000'],
                ['codigo' => 'UNI-F4-C', 'nombre' => 'Unidad F4 C', 'superficie_sembrada' => '1.5000'],
                ['codigo' => 'UNI-F4-D', 'nombre' => 'Unidad F4 sin etapa', 'superficie_sembrada' => '1.0000'],
            ])->mapWithKeys(function (array $datos) use ($seccion): array {
                $unidad = UnidadProductiva::updateOrCreate(
                    ['seccion_id' => $seccion->id, 'codigo' => $datos['codigo']],
                    [...$datos, 'fecha_siembra' => now()->subMonths(4)->startOfDay(), 'estado' => 'activa']
                );

                return [$datos['codigo'] => $unidad];
            });

            $siembra = EtapaProductiva::where('codigo', 'SIEMBRA')->firstOrFail();
            $desarrollo = EtapaProductiva::where('codigo', 'DESARROLLO_VEGETATIVO')->firstOrFail();
            $floracion = EtapaProductiva::where('codigo', 'FLORACION')->firstOrFail();
            $inicio = now()->subMonths(4)->startOfDay();
            $cambio = now()->subMonths(2)->startOfDay();

            HistorialEtapa::updateOrCreate(
                ['unidad_productiva_id' => $unidades['UNI-F4-A']->id, 'etapa_productiva_id' => $siembra->id],
                ['fecha_inicio' => $inicio, 'fecha_fin' => $cambio, 'observaciones' => 'Etapa inicial de demostración.', 'estado' => 'finalizada']
            );

            foreach (['UNI-F4-A', 'UNI-F4-B'] as $codigo) {
                HistorialEtapa::updateOrCreate(
                    ['unidad_productiva_id' => $unidades[$codigo]->id, 'etapa_productiva_id' => $desarrollo->id],
                    ['fecha_inicio' => $cambio, 'fecha_fin' => null, 'observaciones' => 'Etapa vigente de demostración.', 'estado' => 'vigente']
                );
            }

            HistorialEtapa::updateOrCreate(
                ['unidad_productiva_id' => $unidades['UNI-F4-C']->id, 'etapa_productiva_id' => $floracion->id],
                ['fecha_inicio' => now()->subMonth()->startOfDay(), 'fecha_fin' => null, 'observaciones' => 'Etapa distinta para consultas agrupadas.', 'estado' => 'vigente']
            );
        });
    }
}
