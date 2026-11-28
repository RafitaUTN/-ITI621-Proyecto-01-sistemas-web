<?php

namespace App\Http\Requests;

use App\Models\Lote;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Lote::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'codigo' => [
                'required',
                'string',
                'max:50',
                Rule::unique('lotes', 'codigo')
                    ->where('finca_id', $this->route('finca')->id),
            ],
            'nombre' => ['required', 'string', 'max:255'],
            'area_total' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,4',
                'max:99999999.9999',
            ],
            'estado' => [
                'required',
                Rule::in(['activo', 'inactivo']),
            ],
        ];
    }
}
