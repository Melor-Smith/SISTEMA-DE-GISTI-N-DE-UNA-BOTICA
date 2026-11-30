<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Cierre de mes (no se puede deshacer).
 * Solo revisa forma y tipos: las reglas de negocio las aplica PostgreSQL.
 */
class CerrarMesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'anio' => 'required|integer|between:2000,2100',
            'mes' => 'required|integer|between:1,12',
        ];
    }
}
