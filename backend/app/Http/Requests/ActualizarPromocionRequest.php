<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Solo se pueden cambiar el nombre y la fecha de fin.
 * Solo revisa forma y tipos: las reglas de negocio las aplica PostgreSQL.
 */
class ActualizarPromocionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => 'sometimes|string|max:80',
            'fecha_fin' => 'sometimes|date_format:Y-m-d',
        ];
    }
}
