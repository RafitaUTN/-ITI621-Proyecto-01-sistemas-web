<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UnidadProductivaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'seccion_id' => $this->seccion_id,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'superficie_sembrada' => $this->superficie_sembrada,
            'fecha_siembra' => $this->fecha_siembra?->format('Y-m-d'),
            'estado' => $this->estado,
            'etapa_vigente' => $this->when(
                $this->relationLoaded('historialVigente'),
                fn () => $this->historialVigente
                    ? new HistorialEtapaResource($this->historialVigente)
                    : null
            ),
            'fecha_registro' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
