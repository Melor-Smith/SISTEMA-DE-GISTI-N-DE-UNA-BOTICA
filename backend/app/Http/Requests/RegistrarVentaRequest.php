<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Venta con sus líneas. precio_unitario solo si el vendedor escribe un descuento manual.
 * Solo revisa forma y tipos: las reglas de negocio las aplica PostgreSQL.
 */
class RegistrarVentaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo_comprobante' => 'required|in:BOLETA,FACTURA',
            'numero_comprobante' => 'required|string|max:13',
            'documento_cliente' => 'nullable|string|max:11',
            'lineas' => 'required|array|min:1',
            'lineas.*.id_lote' => 'required|integer',
            'lineas.*.cantidad' => 'required|integer|min:1',
            'lineas.*.precio_unitario' => 'nullable|numeric|gt:0',
        ];
    }
}
