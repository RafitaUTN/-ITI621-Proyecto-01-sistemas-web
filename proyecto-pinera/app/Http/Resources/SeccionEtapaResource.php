<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SeccionEtapaResource extends JsonResource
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
            'lote_id' => $this->lote_id,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'area_sembrada' => $this->area_sembrada,
            'estado' => $this->estado,
            'unidades_en_etapa' => UnidadProductivaResource::collection(
                $this->unidadesProductivas
            ),
        ];
    }
}
