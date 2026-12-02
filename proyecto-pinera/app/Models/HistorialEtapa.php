<?php

namespace App\Models;

use Database\Factories\HistorialEtapaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistorialEtapa extends Model
{
    /** @use HasFactory<HistorialEtapaFactory> */
    use HasFactory;

    protected $table = 'historial_etapas';

    protected $fillable = [
        'unidad_productiva_id', 'etapa_productiva_id', 'fecha_inicio',
        'fecha_fin', 'observaciones', 'estado',
    ];

    protected function casts(): array
    {
        return ['fecha_inicio' => 'date', 'fecha_fin' => 'date'];
    }

    public function unidadProductiva(): BelongsTo
    {
        return $this->belongsTo(UnidadProductiva::class);
    }

    public function etapaProductiva(): BelongsTo
    {
        return $this->belongsTo(EtapaProductiva::class);
    }
}
