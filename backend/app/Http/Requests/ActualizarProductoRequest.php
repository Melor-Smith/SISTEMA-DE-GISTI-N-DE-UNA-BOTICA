<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Cambios de producto. Nunca costo_promedio, código ni registro sanitario.
 * Solo revisa forma y tipos: las reglas de negocio las aplica PostgreSQL.
 */
class ActualizarProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_categoria' => 'sometimes|integer',
            'id_ubicacion' => 'sometimes|integer',
            'id_laboratorio' => 'sometimes|integer',
            'nombre_producto' => 'sometimes|string|max:100',
            'concentracion' => 'sometimes|nullable|string|max:30',
            'forma_farmaceutica' => 'sometimes|string|max:30',
            'tipo_empaque' => 'sometimes|string|max:20',
            'unidades_por_empaque' => 'sometimes|integer',
            'precio_venta' => 'sometimes|numeric',
            'stock_minimo' => 'sometimes|integer',
            'margen_objetivo' => 'sometimes|numeric',
            'costo_promedio' => 'prohibited',
        ];
    }
}
