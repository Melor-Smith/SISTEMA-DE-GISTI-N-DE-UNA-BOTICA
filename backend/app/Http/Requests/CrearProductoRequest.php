<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Producto nuevo. El costo promedio no se envía: lo calcula la base.
 * Solo revisa forma y tipos: las reglas de negocio las aplica PostgreSQL.
 */
class CrearProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_categoria' => 'required|integer',
            'id_ubicacion' => 'required|integer',
            'id_laboratorio' => 'required|integer',
            'codigo_producto' => 'required|string|max:15',
            'nombre_producto' => 'required|string|max:100',
            'concentracion' => 'nullable|string|max:30',
            'forma_farmaceutica' => 'required|string|max:30',
            'tipo_empaque' => 'required|string|max:20',
            'unidades_por_empaque' => 'required|integer',
            'registro_sanitario' => 'required|string|max:20',
            'precio_venta' => 'required|numeric',
            'stock_minimo' => 'sometimes|integer',
            'margen_objetivo' => 'sometimes|numeric',
        ];
    }
}
