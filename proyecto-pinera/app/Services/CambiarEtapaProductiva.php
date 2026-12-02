<?php

namespace App\Services;

use App\Models\EtapaProductiva;
use App\Models\HistorialEtapa;
use App\Models\UnidadProductiva;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CambiarEtapaProductiva
{
    public function __construct(private BloquearJerarquiaSeccion $bloquearJerarquia) {}

    public function cambiar(UnidadProductiva $unidad, array $datos): HistorialEtapa
    {
        return DB::transaction(function () use ($unidad, $datos): HistorialEtapa {
            $this->bloquearJerarquia->bloquear($unidad->seccion_id);

            $unidad = UnidadProductiva::query()
                ->lockForUpdate()
                ->findOrFail($unidad->id);

            if (
                $unidad->estado !== 'activa' ||
                $unidad->seccion->estado !== 'activa' ||
                $unidad->seccion->lote->estado !== 'activo' ||
                $unidad->seccion->lote->finca->estado !== 'activa'
            ) {
                throw ValidationException::withMessages([
                    'unidad_productiva' => [
                        'La unidad y su jerarquía deben estar activas para cambiar de etapa.',
                    ],
                ]);
            }

            $etapa = EtapaProductiva::query()
                ->lockForUpdate()
                ->findOrFail($datos['etapa_productiva_id']);

            if ($etapa->estado !== 'activa') {
                throw ValidationException::withMessages([
                    'etapa_productiva_id' => [
                        'La etapa productiva debe estar activa.',
                    ],
                ]);
            }

            $vigentes = $unidad->historialEtapas()
                ->where('estado', 'vigente')
                ->whereNull('fecha_fin')
                ->lockForUpdate()
                ->get();

            if ($vigentes->count() > 1) {
                throw ValidationException::withMessages([
                    'historial' => [
                        'La unidad tiene más de una etapa vigente y requiere revisión.',
                    ],
                ]);
            }

            $vigente = $vigentes->first();
            $fechaInicio = $datos['fecha_inicio'];
            $fechaSiembra = $unidad->fecha_siembra->format('Y-m-d');

            if ($fechaInicio < $fechaSiembra) {
                throw ValidationException::withMessages([
                    'fecha_inicio' => [
                        'La etapa no puede iniciar antes de la fecha de siembra.',
                    ],
                ]);
            }

            if ($vigente !== null) {
                if ($vigente->etapa_productiva_id === $etapa->id) {
                    throw ValidationException::withMessages([
                        'etapa_productiva_id' => [
                            'La unidad ya se encuentra en la etapa indicada.',
                        ],
                    ]);
                }

                if ($fechaInicio < $vigente->fecha_inicio->format('Y-m-d')) {
                    throw ValidationException::withMessages([
                        'fecha_inicio' => [
                            'La nueva etapa no puede iniciar antes que la etapa vigente.',
                        ],
                    ]);
                }

                $vigente->update([
                    'fecha_fin' => $fechaInicio,
                    'estado' => 'finalizada',
                ]);
            }

            return $unidad->historialEtapas()->create([
                'etapa_productiva_id' => $etapa->id,
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => null,
                'observaciones' => $datos['observaciones'] ?? null,
                'estado' => 'vigente',
            ])->load('etapaProductiva');
        });
    }
}
