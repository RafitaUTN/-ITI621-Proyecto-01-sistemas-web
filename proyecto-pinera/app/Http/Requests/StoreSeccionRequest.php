<?php

namespace App\Http\Requests;

use App\Models\Seccion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSeccionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Seccion::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'lote_id' => [
                'required',
                'integer',
                Rule::exists('lotes', 'id')
                    ->whereNull('deleted_at'),
            ],
            'codigo' => [
                'required',
                'string',
                'max:50',
                Rule::unique('secciones', 'codigo')
                    ->where('lote_id', $this->integer('lote_id')),
            ],
            'nombre' => [
                'required',
                'string',
                'max:255',
            ],
            'area_total' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,4',
                'max:99999999.9999',
            ],
            'estado' => [
                'required',
                Rule::in(['activa', 'inactiva']),
            ],
        ];
    }
}
