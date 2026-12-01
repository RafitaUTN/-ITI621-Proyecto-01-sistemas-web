<?php

namespace App\Models;

use Database\Factories\UnidadProductivaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class UnidadProductiva extends Model
{
    /** @use HasFactory<UnidadProductivaFactory> */
    use HasFactory;

    protected $table = 'unidades_productivas';

    protected $fillable = [
        'seccion_id', 'codigo', 'nombre', 'superficie_sembrada',
        'fecha_siembra', 'estado',
    ];

    protected function casts(): array
    {
        return [
            'superficie_sembrada' => 'decimal:4',
            'fecha_siembra' => 'date',
        ];
    }

    public function seccion(): BelongsTo
    {
        return $this->belongsTo(Seccion::class);
    }

    public function historialEtapas(): HasMany
    {
        return $this->hasMany(HistorialEtapa::class);
    }

    public function historialVigente(): HasOne
    {
        return $this->hasOne(HistorialEtapa::class)
            ->where('estado', 'vigente')
            ->whereNull('fecha_fin');
    }
}
