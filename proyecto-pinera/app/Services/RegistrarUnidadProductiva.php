<?php

namespace App\Services;

use App\Models\UnidadProductiva;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrarUnidadProductiva
{
    public function __construct(private BloquearJerarquiaSeccion $bloquearJerarquia) {}

    public function registrar(array $datos): UnidadProductiva
    {
        return DB::transaction(function () use ($datos): UnidadProductiva {
            $seccion = $this->bloquearJerarquia->bloquear((int) $datos['seccion_id']);

            if ($seccion->estado !== 'activa' || $seccion->lote->estado !== 'activo' || $seccion->lote->finca->estado !== 'activa') {
                throw ValidationException::withMessages([
                    'seccion_id' => ['La finca, el lote y la sección deben estar activos.'],
                ]);
            }

            $areaSembrada = $this->escalar($seccion->area_sembrada);
            if ($areaSembrada === 0) {
                throw ValidationException::withMessages([
                    'seccion_id' => ['La sección debe tener área sembrada para registrar unidades productivas.'],
                ]);
            }

            $areaAsignada = $this->escalar($seccion->unidadesProductivas()
                ->lockForUpdate()
                ->get(['superficie_sembrada'])
                ->sum('superficie_sembrada'));
            $areaSolicitada = $this->escalar($datos['superficie_sembrada']);

            if ($areaAsignada + $areaSolicitada > $areaSembrada) {
                throw ValidationException::withMessages([
                    'superficie_sembrada' => ['La superficie acumulada de las unidades no puede superar el área sembrada de la sección.'],
                ]);
            }

            return $seccion->unidadesProductivas()->create($datos);
        });
    }

    private function escalar(int|float|string $valor): int
    {
        return (int) round((float) $valor * 10000);
    }
}
