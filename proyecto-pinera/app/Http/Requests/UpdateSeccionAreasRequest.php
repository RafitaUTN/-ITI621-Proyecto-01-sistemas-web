<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSeccionAreasRequest extends FormRequest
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
        return [
            'area_sin_preparar' => [
                'required',
                'numeric',
                'min:0',
                'decimal:0,4',
            ],

            'area_preparada' => [
                'required',
                'numeric',
                'min:0',
                'decimal:0,4',
            ],

            'area_sembrada' => [
                'required',
                'numeric',
                'min:0',
                'decimal:0,4',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'area_sin_preparar.required' =>
                'El área sin preparar es obligatoria.',

            'area_preparada.required' =>
                'El área preparada es obligatoria.',

            'area_sembrada.required' =>
                'El área sembrada es obligatoria.',

            '*.numeric' =>
                'El área debe ser un valor numérico.',

            '*.min' =>
                'El área no puede ser negativa.',

            '*.decimal' =>
                'El área debe tener máximo cuatro decimales.',
        ];
    }
}
