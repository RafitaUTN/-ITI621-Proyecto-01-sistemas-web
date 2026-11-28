<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SeccionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lote_id' => $this->lote_id,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'area_total' => $this->area_total,
            'estado' => $this->estado,
            'fecha_registro' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
