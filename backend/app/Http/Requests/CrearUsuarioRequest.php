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
            'id_empleado' => 'required_without:empleado|nullable|integer',
            'empleado' => 'required_without:id_empleado|nullable|array',
            'empleado.dni' => 'required_with:empleado|string|size:8',
            'empleado.nombre_empleado' => 'required_with:empleado|string|max:100',
            'empleado.cargo' => 'required_with:empleado|string|max:40',
            'usuario' => 'required|string|max:30|regex:/^[A-Za-z0-9._-]+$/',
            'clave' => 'required|string|min:8|max:100',
            'rol' => 'required|in:DUENO,RECEPCIONISTA',
        ];
    }
}
