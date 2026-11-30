<?php

namespace App\Repositories;

use App\Support\Datos;
use Illuminate\Support\Facades\DB;

class InicioRepository
{
    public function alertasDeStock(): array
    {
        return Datos::filas(DB::select(
            "SELECT codigo_producto, producto, ubicacion, stock_vendible, stock_minimo, estado
               FROM v_stock_producto
              WHERE estado <> 'NORMAL'
              ORDER BY estado, codigo_producto"
        ));
    }

    public function lotesPorVencer(): array
    {
        return Datos::filas(DB::select('SELECT * FROM v_lotes_por_vencer ORDER BY fecha_vencimiento'));
    }

    public function promocionesVigentes(): array
    {
        return Datos::filas(DB::select('SELECT * FROM v_promociones_vigentes ORDER BY fecha_fin, nombre'));
    }

    /** Solo administrador: valor del inventario a costo y a precio de venta. */
    public function resumenInventario(): ?array
    {
        return Datos::fila(DB::selectOne(
            'SELECT COALESCE(SUM(valor_costo), 0) AS inventario_costo,
                    COALESCE(SUM(valor_venta), 0) AS inventario_venta,
                    COALESCE(SUM(ganancia_potencial), 0) AS ganancia_potencial
               FROM v_valorizacion_producto'
        ));
    }

    /** Solo administrador. */
    public function gananciaDelAnio(int $anio): ?array
    {
        return Datos::fila(DB::selectOne('SELECT * FROM v_ganancia_anual WHERE anio = ?', [$anio]));
    }

    /** Solo administrador. */
    public function gananciaPorMes(int $anio): array
    {
        return Datos::filas(DB::select(
            'SELECT mes, estado, ingresos, ganancia FROM v_ganancia_mensual WHERE anio = ? ORDER BY mes',
            [$anio]
        ));
    }
}
