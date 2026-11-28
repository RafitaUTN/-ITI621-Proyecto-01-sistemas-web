<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
        'estado',
    ];

    protected function casts(): array
    {
        return ['area_total' => 'decimal:4'];
    }

    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }
}
