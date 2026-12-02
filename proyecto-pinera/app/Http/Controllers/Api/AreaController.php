<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Finca;
use App\Models\Lote;
use App\Models\Seccion;
use App\Services\ResumenAreas;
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
        return app(ResumenAreas::class)->calcular($consulta, $areaTotal);
    }
}
