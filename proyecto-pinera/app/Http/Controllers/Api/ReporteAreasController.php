<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SeccionResource;
use App\Models\Finca;
use App\Models\Lote;
use App\Models\Seccion;
use App\Services\ResumenAreas;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ReporteAreasController extends Controller
{
    public function index(ResumenAreas $resumen): JsonResponse
    {
        Gate::authorize('viewAny', Finca::class);
        Gate::authorize('viewAny', Lote::class);
        Gate::authorize('viewAny', Seccion::class);

        return response()->json(['data' => Finca::query()->with(['lotes.secciones'])->orderBy('id')->get()->map(
            fn (Finca $finca): array => $this->finca($finca, $resumen)
        )]);
    }

    public function show(Finca $finca, ResumenAreas $resumen): JsonResponse
    {
        Gate::authorize('view', $finca);
        Gate::authorize('viewAny', Lote::class);
        Gate::authorize('viewAny', Seccion::class);

        $finca->load('lotes.secciones');

        return response()->json(['data' => $this->finca($finca, $resumen)]);
    }

    private function finca(Finca $finca, ResumenAreas $resumen): array
    {
        $lotes = $finca->lotes->sortBy('id')->values();

        return [
            'finca_id' => $finca->id,
            'nombre' => $finca->nombre,
            'resumen' => $resumen->calcularSecciones($lotes->flatMap(fn (Lote $lote) => $lote->secciones), (float) $finca->area_total),
            'lotes' => $lotes->map(fn (Lote $lote): array => [
                'lote_id' => $lote->id,
                'nombre' => $lote->nombre,
                'resumen' => $resumen->calcularSecciones($lote->secciones, (float) $lote->area_total),
                'secciones' => $lote->secciones->map(fn (Seccion $seccion): array => [
                    'seccion_id' => $seccion->id,
                    'nombre' => $seccion->nombre,
                    'area_total' => $seccion->area_total,
                    'area_sin_preparar' => $seccion->area_sin_preparar,
                    'area_preparada' => $seccion->area_preparada,
                    'area_sembrada' => $seccion->area_sembrada,
                    'area_disponible' => (new SeccionResource($seccion))->resolve()['area_disponible'],
                ])->values(),
            ])->values(),
        ];
    }
}
