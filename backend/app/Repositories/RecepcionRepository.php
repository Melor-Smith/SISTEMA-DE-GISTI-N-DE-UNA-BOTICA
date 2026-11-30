<?php

namespace App\Repositories;

use App\Support\Datos;
use Illuminate\Support\Facades\DB;

class RecepcionRepository
{
    /**
     * El vendedor no lee detalle_recepcion directamente: los totales salen de
     * la vista v_detalle_recepcion, que sí puede consultar.
     */
    public function listar(): array
    {
        return Datos::filas(DB::select(
            'SELECT r.id_recepcion, r.numero_documento, r.fecha_recepcion, r.id_proveedor,
                    pr.razon_social AS proveedor, e.nombre_empleado AS responsable,
                    COUNT(v.codigo_lote) AS lineas, COALESCE(SUM(v.subtotal), 0) AS total
               FROM recepcion r
               JOIN proveedor pr ON pr.id_proveedor = r.id_proveedor
               JOIN empleado e   ON e.id_empleado = r.id_empleado
               LEFT JOIN v_detalle_recepcion v
                      ON v.numero_documento = r.numero_documento AND v.proveedor = pr.razon_social
              GROUP BY r.id_recepcion, pr.razon_social, e.nombre_empleado
              ORDER BY r.fecha_recepcion DESC, r.id_recepcion DESC
              LIMIT 200'
        ));
    }

    public function cabecera(int $id): ?array
    {
        return Datos::fila(DB::selectOne(
            'SELECT r.id_recepcion, r.numero_documento, r.fecha_recepcion, r.id_proveedor,
                    pr.ruc, pr.razon_social AS proveedor, e.nombre_empleado AS responsable
               FROM recepcion r
               JOIN proveedor pr ON pr.id_proveedor = r.id_proveedor
               JOIN empleado e   ON e.id_empleado = r.id_empleado
              WHERE r.id_recepcion = ?',
            [$id]
        ));
    }

    public function lineas(string $numeroDocumento, string $proveedor): array
    {
        return Datos::filas(DB::select(
            'SELECT codigo_lote, cantidad_recibida, costo_unitario, subtotal
               FROM v_detalle_recepcion WHERE numero_documento = ? AND proveedor = ?
              ORDER BY codigo_lote',
            [$numeroDocumento, $proveedor]
        ));
    }

    public function crearCabecera(int $idProveedor, int $idEmpleado, string $fecha, string $numeroDocumento): int
    {
        return (int) DB::selectOne(
            'INSERT INTO recepcion (id_proveedor, id_empleado, fecha_recepcion, numero_documento)
             VALUES (?, ?, ?, ?) RETURNING id_recepcion',
            [$idProveedor, $idEmpleado, $fecha, $numeroDocumento]
        )->id_recepcion;
    }

    /** El disparador suma el stock, recalcula el costo promedio y, si hace falta, sube el precio. */
    public function agregarLinea(int $idRecepcion, int $idLote, int $cantidad, float $costoUnitario): void
    {
        DB::insert(
            'INSERT INTO detalle_recepcion (id_recepcion, id_lote, cantidad_recibida, costo_unitario) VALUES (?, ?, ?, ?)',
            [$idRecepcion, $idLote, $cantidad, $costoUnitario]
        );
    }

    /** @param int[] $idsProducto */
    public function precios(array $idsProducto): array
    {
        if ($idsProducto === []) {
            return [];
        }

        return Datos::filas(DB::select(
            'SELECT id_producto, codigo_producto, nombre_producto, precio_venta
               FROM producto WHERE id_producto = ANY(?::int[])',
            ['{'.implode(',', array_map('intval', $idsProducto)).'}']
        ));
    }

    /** Solo administrador: lo que aún se puede devolver de cada lote de la recepción. */
    public function devolvibles(int $idRecepcion): array
    {
        return Datos::filas(DB::select(
            "SELECT d.id_lote, p.codigo_producto || '-' || l.numero_lote AS codigo_lote,
                    p.nombre_producto || COALESCE(' ' || p.concentracion, '') AS producto,
                    d.cantidad_recibida, COALESCE(SUM(m.cantidad), 0) AS devuelto, l.stock_actual,
                    LEAST(d.cantidad_recibida - COALESCE(SUM(m.cantidad), 0), l.stock_actual) AS maximo_devolvible
               FROM detalle_recepcion d
               JOIN lote l     ON l.id_lote = d.id_lote
               JOIN producto p ON p.id_producto = l.id_producto
               LEFT JOIN movimiento_inventario m
                      ON m.id_recepcion = d.id_recepcion AND m.id_lote = d.id_lote AND m.tipo_movimiento = 'DEVOLUCION'
              WHERE d.id_recepcion = ?
              GROUP BY d.id_detalle_recepcion, l.id_lote, p.id_producto
              ORDER BY codigo_lote",
            [$idRecepcion]
        ));
    }
}
