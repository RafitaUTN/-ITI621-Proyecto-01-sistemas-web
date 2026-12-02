<?php

namespace App\Http\Requests;

use App\Models\UnidadProductiva;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUnidadProductivaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', UnidadProductiva::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'seccion_id' => [
                'required',
                'integer',
                Rule::exists('secciones', 'id')->whereNull('deleted_at'),
            ],
            'codigo' => [
                'required', 'string', 'max:50',
                Rule::unique('unidades_productivas', 'codigo')
                    ->where('seccion_id', $this->integer('seccion_id')),
            ],
            'nombre' => ['required', 'string', 'max:255'],
            'superficie_sembrada' => [
                'required', 'numeric', 'gt:0', 'decimal:0,4', 'max:99999999.9999',
            ],
            'fecha_siembra' => ['required', 'date_format:Y-m-d'],
            'estado' => ['required', Rule::in(['activa', 'inactiva'])],
        ];
    }
}
