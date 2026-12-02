<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEtapaProductivaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(
            'update',
            $this->route('etapaProductiva')
        ) ?? false;
    }

    public function rules(): array
    {
        $etapaProductiva = $this->route('etapaProductiva');

        return [
            'codigo' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('etapas_productivas', 'codigo')
                    ->ignore($etapaProductiva),
            ],
            'nombre' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],
            'descripcion' => [
                'sometimes',
                'nullable',
                'string',
                'max:1000',
            ],
            'orden' => [
                'sometimes',
                'required',
                'integer',
                'min:1',
                'max:65535',
                Rule::unique('etapas_productivas', 'orden')
                    ->ignore($etapaProductiva),
            ],
            'estado' => [
                'sometimes',
                'required',
                Rule::in(['activa', 'inactiva']),
            ],
        ];
    }
}
