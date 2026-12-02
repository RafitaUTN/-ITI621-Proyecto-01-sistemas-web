<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ResumenAreas
{
    public function calcular(Builder $consulta, float $areaTotal): array
    {
        $totales = $consulta->selectRaw('
            COUNT(*) as cantidad,
            COALESCE(SUM(area_total), 0) as total_secciones,
            COALESCE(SUM(area_sin_preparar), 0) as sin_preparar,
            COALESCE(SUM(area_preparada), 0) as preparada,
            COALESCE(SUM(area_sembrada), 0) as sembrada
        ')->first();

        return $this->formatear($areaTotal, (float) $totales->total_secciones, (float) $totales->sin_preparar, (float) $totales->preparada, (float) $totales->sembrada, (int) $totales->cantidad);
    }

    public function calcularSecciones(Collection $secciones, float $areaTotal): array
    {
        return $this->formatear($areaTotal, (float) $secciones->sum('area_total'), (float) $secciones->sum('area_sin_preparar'), (float) $secciones->sum('area_preparada'), (float) $secciones->sum('area_sembrada'), $secciones->count());
    }

    private function formatear(float $areaTotal, float $totalSecciones, float $sinPreparar, float $preparada, float $sembrada, int $cantidad): array
    {
        $formato = fn (float $valor): string => number_format($valor, 4, '.', '');

        return [
            'area_total' => $formato($areaTotal),
            'area_total_secciones' => $formato($totalSecciones),
            'area_sin_preparar' => $formato($sinPreparar),
            'area_preparada' => $formato($preparada),
            'area_sembrada' => $formato($sembrada),
            'area_disponible' => $formato($totalSecciones - $sinPreparar - $preparada - $sembrada),
            'area_sin_asignar_a_secciones' => $formato($areaTotal - $totalSecciones),
            'cantidad_secciones' => $cantidad,
            'unidad' => 'hectareas',
        ];
    }
}
