<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Finca;
use App\Models\Lote;
use App\Models\Seccion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class AreaController extends Controller
{
    public function resumenPorLote(Lote $lote): JsonResponse
    {
        Gate::authorize('view', $lote);
        Gate::authorize('viewAny', Seccion::class);

        abort_unless($lote->finca()->exists(), 404);

        $consulta = Seccion::query()
            ->where('lote_id', $lote->id);

        return response()->json([
            'data' => [
                'lote_id' => $lote->id,
                'nombre' => $lote->nombre,
                ...$this->calcularResumen(
                    $consulta,
                    (float) $lote->area_total
                ),
            ],
        ]);
    }

    public function resumenPorFinca(Finca $finca): JsonResponse
    {
        Gate::authorize('view', $finca);
        Gate::authorize('viewAny', Seccion::class);

        $consulta = Seccion::query()
            ->whereHas('lote', function ($query) use ($finca) {
                $query->where('finca_id', $finca->id);
            });

        return response()->json([
            'data' => [
                'finca_id' => $finca->id,
                'nombre' => $finca->nombre,
                ...$this->calcularResumen(
                    $consulta,
                    (float) $finca->area_total
                ),
            ],
        ]);
    }

    private function calcularResumen(
        Builder $consulta,
        float $areaTotal
    ): array {
        $totales = $consulta->selectRaw('
            COUNT(*) as cantidad,
            COALESCE(SUM(area_total), 0) as total_secciones,
            COALESCE(SUM(area_sin_preparar), 0) as sin_preparar,
            COALESCE(SUM(area_preparada), 0) as preparada,
            COALESCE(SUM(area_sembrada), 0) as sembrada
        ')->first();

        $totalSecciones = (float) $totales->total_secciones;
        $sinPreparar = (float) $totales->sin_preparar;
        $preparada = (float) $totales->preparada;
        $sembrada = (float) $totales->sembrada;

        $disponible = $totalSecciones
            - $sinPreparar
            - $preparada
            - $sembrada;

        return [
            'area_total' => $this->formato($areaTotal),
            'area_total_secciones' => $this->formato($totalSecciones),
            'area_sin_preparar' => $this->formato($sinPreparar),
            'area_preparada' => $this->formato($preparada),
            'area_sembrada' => $this->formato($sembrada),
            'area_disponible' => $this->formato($disponible),
            'area_sin_asignar_a_secciones' => $this->formato(
                $areaTotal - $totalSecciones
            ),
            'cantidad_secciones' => (int) $totales->cantidad,
            'unidad' => 'hectareas',
        ];
    }

    private function formato(float $valor): string
    {
        return number_format($valor, 4, '.', '');
    }
}
