<?php

namespace App\Services;

use App\Models\Finca;
use App\Models\Lote;
use App\Models\Seccion;

class BloquearJerarquiaSeccion
{
    public function bloquear(int $seccionId): Seccion
    {
        $seccion = Seccion::query()->select(['id', 'lote_id'])->findOrFail($seccionId);
        $lote = Lote::query()->select(['id', 'finca_id'])->findOrFail($seccion->lote_id);

        Finca::query()->lockForUpdate()->findOrFail($lote->finca_id);
        Lote::query()->lockForUpdate()->findOrFail($lote->id);

        return Seccion::query()->lockForUpdate()->findOrFail($seccionId);
    }
}
