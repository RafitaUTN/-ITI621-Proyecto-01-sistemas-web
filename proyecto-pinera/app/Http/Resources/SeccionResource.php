<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SeccionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $total = (float) $this->area_total;

        $sinPreparar = (float) $this->area_sin_preparar;
        $preparada = (float) $this->area_preparada;
        $sembrada = (float) $this->area_sembrada;

        $disponible = round(
            $total - $sinPreparar - $preparada - $sembrada,
            4
        );

        return [
            'id' => $this->id,
            'lote_id' => $this->lote_id,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'area_total' => $this->area_total,
            'area_sin_preparar' => $this->area_sin_preparar,
            'area_preparada' => $this->area_preparada,
            'area_sembrada' => $this->area_sembrada,
            'area_disponible' => number_format(
                max(0, $disponible),
                4,
                '.',
                ''
            ),
            'estado' => $this->estado,
            'fecha_registro' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
