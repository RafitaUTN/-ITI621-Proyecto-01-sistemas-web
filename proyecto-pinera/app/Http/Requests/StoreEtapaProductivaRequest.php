<?php

namespace App\Http\Requests;

use App\Models\EtapaProductiva;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEtapaProductivaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', EtapaProductiva::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'codigo' => [
                'required',
                'string',
                'max:50',
                Rule::unique('etapas_productivas', 'codigo'),
            ],
            'nombre' => [
                'required',
                'string',
                'max:255',
            ],
            'descripcion' => [
                'nullable',
                'string',
                'max:1000',
            ],
            'orden' => [
                'required',
                'integer',
                'min:1',
                'max:65535',
                Rule::unique('etapas_productivas', 'orden'),
            ],
            'estado' => [
                'required',
                Rule::in(['activa', 'inactiva']),
            ],
        ];
    }
}
