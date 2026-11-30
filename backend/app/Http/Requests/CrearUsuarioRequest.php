<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Cuenta de usuario nueva.
 * Solo revisa forma y tipos: las reglas de negocio las aplica PostgreSQL.
 */
class CrearUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_empleado' => 'required|integer',
            'usuario' => 'required|string|max:30|regex:/^[A-Za-z0-9._-]+$/',
            'clave' => 'required|string|min:8|max:100',
            'rol' => 'required|in:DUENO,RECEPCIONISTA',
        ];
    }
}
