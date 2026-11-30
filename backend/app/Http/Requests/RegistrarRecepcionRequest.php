<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Recepción: cada línea usa id_lote o crea un lote con id_producto, numero_lote y fecha_vencimiento.
 * Solo revisa forma y tipos: las reglas de negocio las aplica PostgreSQL.
 */
class RegistrarRecepcionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_proveedor' => 'required|integer',
            'numero_documento' => 'required|string|max:20',
            'fecha_recepcion' => 'required|date_format:Y-m-d',
            'lineas' => 'required|array|min:1',
            'lineas.*.id_lote' => 'nullable|integer',
            'lineas.*.id_producto' => 'required_without:lineas.*.id_lote|nullable|integer',
            'lineas.*.numero_lote' => 'required_without:lineas.*.id_lote|nullable|string|max:20',
            'lineas.*.fecha_vencimiento' => 'required_without:lineas.*.id_lote|nullable|date_format:Y-m-d',
            'lineas.*.cantidad_recibida' => 'required|integer|min:1',
            'lineas.*.costo_unitario' => 'required|numeric|gt:0',
        ];
    }
}
