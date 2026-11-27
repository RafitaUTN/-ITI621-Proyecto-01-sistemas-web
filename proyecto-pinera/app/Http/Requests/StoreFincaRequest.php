<?php

namespace App\Http\Requests;

use App\Models\Finca;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFincaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Finca::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255'],
            'codigo' => ['required', 'string', 'max:50', Rule::unique('fincas', 'codigo')],
            'ubicacion' => ['required', 'string', 'max:255'],
            'area_total' => ['required', 'numeric', 'gt:0', 'decimal:0,4', 'max:99999999.9999'],
            'estado' => ['required', Rule::in(['activa', 'inactiva'])],
        ];
    }
}
