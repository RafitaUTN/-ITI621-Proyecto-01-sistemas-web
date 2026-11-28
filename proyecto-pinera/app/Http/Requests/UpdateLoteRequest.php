<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(
            'update',
            $this->route('lote')
        ) ?? false;
    }

    public function rules(): array
    {
        $lote = $this->route('lote');

        return [
            'codigo' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('lotes', 'codigo')
                    ->where('finca_id', $lote->finca_id)
                    ->ignore($lote),
            ],
            'nombre' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],
            'area_total' => [
                'sometimes',
                'required',
                'numeric',
                'gt:0',
                'decimal:0,4',
                'max:99999999.9999',
            ],
            'estado' => [
                'sometimes',
                'required',
                Rule::in(['activo', 'inactivo']),
            ],
        ];
    }
}
