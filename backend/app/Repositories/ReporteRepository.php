<?php

namespace App\Repositories;

use App\Support\Datos;
use Illuminate\Support\Facades\DB;

/** Reportes gerenciales: solo administrador. Las ganancias salen siempre de las vistas. */
class ReporteRepository
{
    public function mensual(?int $anio): array
    {
        return Datos::filas(DB::select(
            'SELECT * FROM v_ganancia_mensual WHERE (?::int IS NULL OR anio = ?) ORDER BY anio, mes', [$anio, $anio]
        ));
    }

    public function anual(): array
    {
        return Datos::filas(DB::select('SELECT * FROM v_ganancia_anual ORDER BY anio'));
    }

    public function porProducto(?string $desde, ?string $hasta): array
    {
        return Datos::filas(DB::select(
            'SELECT codigo_producto, nombre_producto, SUM(cantidad) AS empaques, SUM(ingreso) AS ingresos,
                    SUM(descuento) AS descuentos, SUM(costo_total) AS costo_ventas, SUM(ganancia) AS ganancia,
                    ROUND(SUM(ganancia) / NULLIF(SUM(ingreso), 0) * 100, 1) AS margen_pct
               FROM v_ganancia_venta
              WHERE (?::date IS NULL OR fecha_venta >= ?::date) AND (?::date IS NULL OR fecha_venta < ?::date + 1)
              GROUP BY codigo_producto, nombre_producto
              ORDER BY ganancia DESC',
            [$desde, $desde, $hasta, $hasta]
        ));
    }

    public function porPromocion(): array
    {
        return Datos::filas(DB::select('SELECT * FROM v_ganancia_promocion ORDER BY fecha_inicio DESC'));
    }

    public function ventas(?string $desde, ?string $hasta): array
    {
        return Datos::filas(DB::select(
            'SELECT * FROM v_ganancia_venta
              WHERE (?::date IS NULL OR fecha_venta >= ?::date) AND (?::date IS NULL OR fecha_venta < ?::date + 1)
              ORDER BY fecha_venta, numero_comprobante',
            [$desde, $desde, $hasta, $hasta]
        ));
    }

    public function valorizacion(): array
    {
        return Datos::filas(DB::select('SELECT * FROM v_valorizacion_producto ORDER BY valor_costo DESC'));
    }

    public function proveedores(): array
    {
        return Datos::filas(DB::select(
            'SELECT pr.id_proveedor, pr.ruc, pr.razon_social,
                    COUNT(DISTINCT r.id_recepcion) AS recepciones,
                    COALESCE(SUM(d.cantidad_recibida), 0) AS empaques_recibidos,
                    COALESCE(SUM(d.cantidad_recibida * d.costo_unitario), 0) AS importe_comprado
               FROM proveedor pr
               LEFT JOIN recepcion r         ON r.id_proveedor = pr.id_proveedor
               LEFT JOIN detalle_recepcion d ON d.id_recepcion = r.id_recepcion
              GROUP BY pr.id_proveedor
              ORDER BY importe_comprado DESC'
        ));
    }

    public function historialDePrecios(): array
    {
        return Datos::filas(DB::select(
            'SELECT h.fecha_cambio, p.codigo_producto, p.nombre_producto, h.precio_anterior, h.precio_nuevo,
                    ROUND(h.costo_promedio, 2) AS costo_promedio, h.origen, e.nombre_empleado AS responsable
               FROM historial_precio h
               JOIN producto p ON p.id_producto = h.id_producto
               LEFT JOIN empleado e ON e.id_empleado = h.id_empleado
              ORDER BY h.id_historial DESC'
        ));
    }

    public function historialDeVencimientos(): array
    {
        return Datos::filas(DB::select(
            "SELECT h.fecha_cambio, p.codigo_producto || '-' || l.numero_lote AS codigo_lote,
                    h.fecha_anterior, h.fecha_nueva, e.nombre_empleado AS responsable
               FROM historial_vencimiento h
               JOIN lote l     ON l.id_lote = h.id_lote
               JOIN producto p ON p.id_producto = l.id_producto
               LEFT JOIN empleado e ON e.id_empleado = h.id_empleado
              ORDER BY h.id_historial_venc DESC"
        ));
    }
}
