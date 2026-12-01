<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HistorialEtapaResource extends JsonResource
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
            'unidad_productiva_id' => $this->unidad_productiva_id,
            'etapa_productiva_id' => $this->etapa_productiva_id,
            'etapa' => $this->when(
                $this->relationLoaded('etapaProductiva'),
                fn () => new EtapaProductivaResource($this->etapaProductiva)
            ),
            'fecha_inicio' => $this->fecha_inicio?->format('Y-m-d'),
            'fecha_fin' => $this->fecha_fin?->format('Y-m-d'),
            'observaciones' => $this->observaciones,
            'estado' => $this->estado,
            'fecha_registro' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
