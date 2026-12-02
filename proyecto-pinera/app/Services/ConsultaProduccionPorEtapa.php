<?php

namespace App\Services;

use App\Models\HistorialEtapa;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use Illuminate\Support\Collection;

class ConsultaProduccionPorEtapa
{
    public function resumenPorEtapa(
        ?int $fincaId = null,
        ?int $loteId = null
    ): Collection {
        $consulta = HistorialEtapa::query()
            ->join('unidades_productivas', 'unidades_productivas.id', '=', 'historial_etapas.unidad_productiva_id')
            ->join('secciones', 'secciones.id', '=', 'unidades_productivas.seccion_id')
            ->join('lotes', 'lotes.id', '=', 'secciones.lote_id')
            ->join('etapas_productivas', 'etapas_productivas.id', '=', 'historial_etapas.etapa_productiva_id')
            ->whereDate('historial_etapas.fecha_inicio', '<=', now()->toDateString())
            ->where(function ($consulta): void {
                $consulta->whereNull('historial_etapas.fecha_fin')
                    ->orWhereDate('historial_etapas.fecha_fin', '>', now()->toDateString());
            })
            ->where('unidades_productivas.estado', 'activa')
            ->where('secciones.estado', 'activa')
            ->where('lotes.estado', 'activo')
            ->whereHas('unidadProductiva.seccion.lote.finca', fn ($finca) => $finca->where('estado', 'activa'))
            ->whereNull('secciones.deleted_at')
            ->whereNull('lotes.deleted_at');

        if ($fincaId !== null) {
            $consulta->where('lotes.finca_id', $fincaId);
        }

        if ($loteId !== null) {
            $consulta->where('lotes.id', $loteId);
        }

        return $consulta
            ->select([
                'etapas_productivas.id',
                'etapas_productivas.codigo',
                'etapas_productivas.nombre',
            ])
            ->selectRaw('COUNT(historial_etapas.id) as cantidad_unidades')
            ->selectRaw('COUNT(DISTINCT unidades_productivas.seccion_id) as cantidad_secciones')
            ->selectRaw('COALESCE(SUM(unidades_productivas.superficie_sembrada), 0) as superficie_sembrada')
            ->groupBy([
                'etapas_productivas.id',
                'etapas_productivas.codigo',
                'etapas_productivas.nombre',
            ])
            ->orderBy('etapas_productivas.id')
            ->get()
            ->map(fn ($fila): array => [
                'etapa_productiva_id' => (int) $fila->id,
                'codigo' => $fila->codigo,
                'nombre' => $fila->nombre,
                'cantidad_unidades' => (int) $fila->cantidad_unidades,
                'cantidad_secciones' => (int) $fila->cantidad_secciones,
                'superficie_sembrada' => $this->formato((float) $fila->superficie_sembrada),
            ]);
    }

    public function totalesAsignacion(
        ?int $fincaId = null,
        ?int $loteId = null
    ): array {
        $secciones = Seccion::query();
        $unidades = UnidadProductiva::query();
        $unidadesConEtapa = UnidadProductiva::query()
            ->where('estado', 'activa')
            ->whereHas('seccion', fn ($seccion) => $seccion
                ->where('estado', 'activa')
                ->whereHas('lote', fn ($lote) => $lote
                    ->where('estado', 'activo')
                    ->whereHas('finca', fn ($finca) => $finca->where('estado', 'activa'))))
            ->whereHas('historialVigente');

        foreach ([$secciones, $unidades, $unidadesConEtapa] as $consulta) {
            if ($consulta->getModel() instanceof Seccion) {
                if ($fincaId !== null) {
                    $consulta->whereHas('lote', fn ($lote) => $lote->where('finca_id', $fincaId));
                }

                if ($loteId !== null) {
                    $consulta->where('lote_id', $loteId);
                }
            } else {
                if ($fincaId !== null) {
                    $consulta->whereHas('seccion.lote', fn ($lote) => $lote->where('finca_id', $fincaId));
                }

                if ($loteId !== null) {
                    $consulta->whereHas('seccion', fn ($seccion) => $seccion->where('lote_id', $loteId));
                }
            }
        }

        $areaSecciones = (float) $secciones->sum('area_sembrada');
        $areaUnidades = (float) $unidades->sum('superficie_sembrada');
        $areaConEtapa = (float) $unidadesConEtapa->sum('superficie_sembrada');

        return [
            'area_sembrada_secciones' => $this->formato($areaSecciones),
            'area_asignada_unidades' => $this->formato($areaUnidades),
            'area_sin_asignar_unidades' => $this->formato(max(0, $areaSecciones - $areaUnidades)),
            'area_unidades_con_etapa' => $this->formato($areaConEtapa),
            'area_unidades_sin_etapa' => $this->formato(max(0, $areaUnidades - $areaConEtapa)),
        ];
    }

    private function formato(float $valor): string
    {
        return number_format($valor, 4, '.', '');
    }
}
