<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Promoción con su alcance por categorías y/o productos.
 * Solo revisa forma y tipos: las reglas de negocio las aplica PostgreSQL.
 */
class CrearPromocionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => 'required|string|max:80',
            'tipo_descuento' => 'required|in:PORCENTAJE,MONTO',
            'valor' => 'required|numeric|gt:0',
            'fecha_inicio' => 'required|date_format:Y-m-d',
            'fecha_fin' => 'required|date_format:Y-m-d',
            'categorias' => 'required_without:productos|array',
            'categorias.*' => 'integer',
            'productos' => 'required_without:categorias|array',
            'productos.*' => 'integer',
        ];
    }
}
