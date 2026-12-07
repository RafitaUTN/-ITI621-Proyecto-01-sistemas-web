<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EtapaProductiva;
use App\Models\Finca;
use App\Models\Lote;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use App\Services\ConsultaProduccionPorEtapa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReporteProduccionController extends Controller
{
    public function __invoke(Request $request, ConsultaProduccionPorEtapa $consulta): JsonResponse
    {
        Gate::authorize('viewAny', Finca::class);
        Gate::authorize('viewAny', Lote::class);
        Gate::authorize('viewAny', Seccion::class);
        Gate::authorize('viewAny', UnidadProductiva::class);
        Gate::authorize('viewAny', EtapaProductiva::class);

        $filtros = $request->validate([
            'finca_id' => ['sometimes', 'required', 'integer', Rule::exists('fincas', 'id')->whereNull('deleted_at')],
            'lote_id' => ['sometimes', 'required', 'integer', Rule::exists('lotes', 'id')->whereNull('deleted_at')],
        ]);

        $fincaId = isset($filtros['finca_id']) ? (int) $filtros['finca_id'] : null;
        $loteId = isset($filtros['lote_id']) ? (int) $filtros['lote_id'] : null;

        if ($fincaId !== null && $loteId !== null && ! Lote::whereKey($loteId)->where('finca_id', $fincaId)->exists()) {
            throw ValidationException::withMessages(['lote_id' => ['El lote no pertenece a la finca indicada.']]);
        }

        return response()->json([
            'data' => $consulta->resumenPorEtapa($fincaId, $loteId),
            'totales' => $consulta->totalesAsignacion($fincaId, $loteId),
            'filtros' => ['finca_id' => $fincaId, 'lote_id' => $loteId],
        ]);
    }
}
