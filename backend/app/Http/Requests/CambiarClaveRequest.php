<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Nueva contraseña de una cuenta.
 * Solo revisa forma y tipos: las reglas de negocio las aplica PostgreSQL.
 */
class CambiarClaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'clave' => 'required|string|min:8|max:100',
        ];
    }
}
