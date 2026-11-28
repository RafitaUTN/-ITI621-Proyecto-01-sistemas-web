<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSeccionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(
            'update',
            $this->route('seccion')
        ) ?? false;
    }

    public function rules(): array
    {
        $seccion = $this->route('seccion');

        return [
            'lote_id' => ['prohibited'],
            'codigo' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('secciones', 'codigo')
                    ->where('lote_id', $seccion->lote_id)
                    ->ignore($seccion),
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
                Rule::in(['activa', 'inactiva']),
            ],
        ];
    }
}
