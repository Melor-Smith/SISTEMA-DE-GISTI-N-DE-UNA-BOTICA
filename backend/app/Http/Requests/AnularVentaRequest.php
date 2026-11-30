<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Anulación de venta (RN-21).
 * Solo revisa forma y tipos: las reglas de negocio las aplica PostgreSQL.
 */
class AnularVentaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'motivo' => 'required|string|max:150',
        ];
    }
}
