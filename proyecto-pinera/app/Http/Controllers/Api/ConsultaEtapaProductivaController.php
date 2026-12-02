<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SeccionEtapaResource;
use App\Http\Resources\UnidadProductivaResource;
use App\Models\EtapaProductiva;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ConsultaEtapaProductivaController extends Controller
{
    public function porSeccion(Seccion $seccion): AnonymousResourceCollection
    {
        Gate::authorize('view', $seccion);
        Gate::authorize('viewAny', UnidadProductiva::class);

        abort_unless(
            $seccion->whereHas('lote.finca')->whereKey($seccion->id)->exists(),
            404
        );

        $areaSembrada = (float) $seccion->area_sembrada;
        $areaAsignada = (float) $seccion->unidadesProductivas()->sum('superficie_sembrada');
        $areaConEtapa = (float) $seccion->unidadesProductivas()
            ->where('estado', 'activa')
            ->whereHas('seccion', fn ($consulta) => $consulta
                ->where('estado', 'activa')
                ->whereHas('lote', fn ($lote) => $lote
                    ->where('estado', 'activo')
                    ->whereHas('finca', fn ($finca) => $finca->where('estado', 'activa'))))
            ->whereHas('historialVigente')
            ->sum('superficie_sembrada');

        return UnidadProductivaResource::collection(
            $seccion->unidadesProductivas()
                ->with([
                    'seccion.lote.finca',
                    'historialVigente.etapaProductiva',
                    'historialProgramado.etapaProductiva',
                ])
                ->orderBy('id')
                ->paginate(15)
        )->additional([
            'seccion' => [
                'id' => $seccion->id,
                'area_sembrada' => $this->formato($areaSembrada),
                'area_asignada_unidades' => $this->formato($areaAsignada),
                'area_sin_asignar_unidades' => $this->formato(max(0, $areaSembrada - $areaAsignada)),
                'area_unidades_con_etapa' => $this->formato($areaConEtapa),
                'area_unidades_sin_etapa' => $this->formato(max(0, $areaAsignada - $areaConEtapa)),
            ],
        ]);
    }

    public function porEtapa(
        EtapaProductiva $etapaProductiva
    ): AnonymousResourceCollection {
        Gate::authorize('view', $etapaProductiva);
        Gate::authorize('viewAny', Seccion::class);
        Gate::authorize('viewAny', UnidadProductiva::class);

        $filtroEtapa = function ($consulta) use ($etapaProductiva): void {
            $consulta->where('etapa_productiva_id', $etapaProductiva->id);
        };

        return SeccionEtapaResource::collection(
            Seccion::query()
                ->where('estado', 'activa')
                ->whereHas('lote', fn ($lote) => $lote
                    ->where('estado', 'activo')
                    ->whereHas('finca', fn ($finca) => $finca->where('estado', 'activa')))
                ->whereHas('unidadesProductivas', fn ($consulta) => $consulta
                    ->where('estado', 'activa')
                    ->whereHas('historialVigente', $filtroEtapa))
                ->with([
                    'unidadesProductivas' => function ($consulta) use ($filtroEtapa): void {
                        $consulta->whereHas('historialVigente', $filtroEtapa)
                            ->where('estado', 'activa')
                            ->with([
                                'seccion.lote.finca',
                                'historialVigente.etapaProductiva',
                                'historialProgramado.etapaProductiva',
                            ])
                            ->orderBy('id');
                    },
                ])
                ->orderBy('id')
                ->paginate(15)
        )->additional([
            'etapa_productiva' => [
                'id' => $etapaProductiva->id,
                'codigo' => $etapaProductiva->codigo,
                'nombre' => $etapaProductiva->nombre,
            ],
        ]);
    }

    private function formato(float $valor): string
    {
        return number_format($valor, 4, '.', '');
    }
}
