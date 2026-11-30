<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Baja, devolución o ajuste. La devolución pide la recepción de origen.
 * Solo revisa forma y tipos: las reglas de negocio las aplica PostgreSQL.
 */
class RegistrarMovimientoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_lote' => 'required|integer',
            'tipo_movimiento' => 'required|in:BAJA,DEVOLUCION,ENTRADA,SALIDA',
            'cantidad' => 'required|integer|min:1',
            'motivo' => 'required|string|max:150',
            'id_recepcion' => 'nullable|integer|required_if:tipo_movimiento,DEVOLUCION|prohibited_unless:tipo_movimiento,DEVOLUCION',
        ];
    }
}
