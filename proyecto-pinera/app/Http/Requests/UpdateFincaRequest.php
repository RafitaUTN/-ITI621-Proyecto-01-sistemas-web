<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFincaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('finca')) ?? false;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:255'],
            'codigo' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('fincas', 'codigo')->ignore($this->route('finca'))],
            'ubicacion' => ['sometimes', 'required', 'string', 'max:255'],
            'area_total' => ['sometimes', 'required', 'numeric', 'gt:0', 'decimal:0,4', 'max:99999999.9999'],
            'estado' => ['sometimes', 'required', Rule::in(['activa', 'inactiva'])],
        ];
    }
}
