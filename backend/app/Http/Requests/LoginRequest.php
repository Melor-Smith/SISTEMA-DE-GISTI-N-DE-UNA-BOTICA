<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Inicio de sesión.
 * Solo revisa forma y tipos: las reglas de negocio las aplica PostgreSQL.
 */
class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'usuario' => 'required|string|max:30',
            'clave' => 'required|string|max:100',
        ];
    }
}
