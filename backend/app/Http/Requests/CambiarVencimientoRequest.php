<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Corrección del vencimiento de un lote (queda en historial_vencimiento).
 * Solo revisa forma y tipos: las reglas de negocio las aplica PostgreSQL.
 */
class CambiarVencimientoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fecha_vencimiento' => 'required|date_format:Y-m-d',
        ];
    }
}
