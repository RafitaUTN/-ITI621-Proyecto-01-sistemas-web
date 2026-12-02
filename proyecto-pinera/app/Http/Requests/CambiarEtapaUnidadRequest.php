<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CambiarEtapaUnidadRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can(
            'update',
            $this->route('unidadProductiva')
        ) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'etapa_productiva_id' => [
                'required', 'integer',
                Rule::exists('etapas_productivas', 'id'),
            ],
            'fecha_inicio' => ['required', 'date_format:Y-m-d'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
