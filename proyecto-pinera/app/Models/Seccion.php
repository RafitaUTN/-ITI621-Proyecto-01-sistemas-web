<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Seccion extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'secciones';

    protected $fillable = [
        'lote_id',
        'codigo',
        'nombre',
        'area_total',
        'area_sin_preparar',
        'area_preparada',
        'area_sembrada',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'area_total' => 'decimal:4',
            'area_sin_preparar' => 'decimal:4',
            'area_preparada' => 'decimal:4',
            'area_sembrada' => 'decimal:4',
        ];
    }

    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }

    public function unidadesProductivas(): HasMany
    {
        return $this->hasMany(UnidadProductiva::class);
    }
}
