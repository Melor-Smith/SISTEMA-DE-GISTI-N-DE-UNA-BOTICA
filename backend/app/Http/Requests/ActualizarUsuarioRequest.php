<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Cambio de rol o de estado de una cuenta.
 * Solo revisa forma y tipos: las reglas de negocio las aplica PostgreSQL.
 */
class ActualizarUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rol' => 'sometimes|in:DUENO,RECEPCIONISTA',
            'activo' => 'sometimes|boolean',
        ];
    }
}
