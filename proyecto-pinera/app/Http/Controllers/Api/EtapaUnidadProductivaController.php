<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CambiarEtapaUnidadRequest;
use App\Http\Resources\HistorialEtapaResource;
use App\Models\UnidadProductiva;
use App\Services\CambiarEtapaProductiva;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class EtapaUnidadProductivaController extends Controller
{
    public function cambiar(
        CambiarEtapaUnidadRequest $request,
        UnidadProductiva $unidadProductiva,
        CambiarEtapaProductiva $cambiarEtapa
    ): JsonResponse {
        Gate::authorize('update', $unidadProductiva);

        $historial = $cambiarEtapa->cambiar(
            $unidadProductiva,
            $request->validated()
        );

        return response()->json([
            'data' => (new HistorialEtapaResource($historial))
                ->resolve($request),
        ]);
    }

    public function etapa(
        Request $request,
        UnidadProductiva $unidadProductiva
    ): JsonResponse {
        Gate::authorize('view', $unidadProductiva);

        $vigente = $unidadProductiva->historialVigente()
            ->with('etapaProductiva')
            ->first();

        return response()->json([
            'data' => [
                'unidad_productiva_id' => $unidadProductiva->id,
                'etapa_vigente' => $vigente === null
                    ? null
                    : (new HistorialEtapaResource($vigente))->resolve($request),
            ],
        ]);
    }

    public function historial(
        UnidadProductiva $unidadProductiva
    ): AnonymousResourceCollection {
        Gate::authorize('view', $unidadProductiva);

        return HistorialEtapaResource::collection(
            $unidadProductiva->historialEtapas()
                ->with('etapaProductiva')
                ->orderBy('fecha_inicio')
                ->orderBy('id')
                ->paginate(15)
        );
    }
}
