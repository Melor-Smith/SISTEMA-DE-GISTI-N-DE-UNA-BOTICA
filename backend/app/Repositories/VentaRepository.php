<?php

namespace App\Repositories;

use App\Support\Datos;
use Illuminate\Support\Facades\DB;

/**
 * Seguridad por filas (07_tecnico.sql): con el rol técnico, PostgreSQL solo
 * devuelve sus ventas del día; con el administrador, todas.
 */
class VentaRepository
{
    public function listar(?string $desde, ?string $hasta, ?string $estado): array
    {
        return Datos::filas(DB::select(
            'SELECT v.id_venta, v.fecha_venta, v.tipo_comprobante, v.numero_comprobante, v.documento_cliente,
                    v.estado, e.nombre_empleado AS vendedor,
                    COUNT(d.id_detalle_venta) AS lineas,
                    COALESCE(SUM(d.cantidad * d.precio_unitario), 0) AS total
               FROM venta v
               JOIN empleado e ON e.id_empleado = v.id_empleado
               LEFT JOIN detalle_venta d ON d.id_venta = v.id_venta
              WHERE (?::date IS NULL OR v.fecha_venta >= ?::date)
                AND (?::date IS NULL OR v.fecha_venta < ?::date + 1)
                AND (?::text IS NULL OR v.estado = ?)
              GROUP BY v.id_venta, e.nombre_empleado
              ORDER BY v.fecha_venta DESC
              LIMIT 200',
            [$desde, $desde, $hasta, $hasta, $estado, $estado]
        ));
    }

    public function cabecera(int $id): ?array
    {
        return Datos::fila(DB::selectOne(
            'SELECT v.id_venta, v.fecha_venta, v.tipo_comprobante, v.numero_comprobante, v.documento_cliente,
                    v.estado, v.id_empleado, e.nombre_empleado AS vendedor,
                    v.fecha_anulacion, v.motivo_anulacion, ea.nombre_empleado AS anulado_por
               FROM venta v
               JOIN empleado e       ON e.id_empleado = v.id_empleado
               LEFT JOIN empleado ea ON ea.id_empleado = v.id_empleado_anula
              WHERE v.id_venta = ?',
            [$id]
        ));
    }

    /** Solo columnas que el vendedor puede leer (sin costo_unitario). */
    public function lineas(int $idVenta): array
    {
        return Datos::filas(DB::select(
            "SELECT d.id_detalle_venta, d.id_lote, p.codigo_producto || '-' || l.numero_lote AS codigo_lote,
                    p.nombre_producto || COALESCE(' ' || p.concentracion, '') AS producto,
                    d.cantidad, d.precio_lista, d.precio_unitario, pr.nombre AS promocion,
                    d.cantidad * d.precio_unitario AS subtotal,
                    d.cantidad * (d.precio_lista - d.precio_unitario) AS descuento
               FROM detalle_venta d
               JOIN lote l      ON l.id_lote = d.id_lote
               JOIN producto p  ON p.id_producto = l.id_producto
               LEFT JOIN promocion pr ON pr.id_promocion = d.id_promocion
              WHERE d.id_venta = ?
              ORDER BY d.id_detalle_venta",
            [$idVenta]
        ));
    }

    /** La fecha la pone la base (DEFAULT now(), 06_mejoras.sql). */
    public function crearCabecera(int $idEmpleado, string $tipo, string $numero, ?string $documentoCliente): int
    {
        return (int) DB::selectOne(
            'INSERT INTO venta (id_empleado, tipo_comprobante, numero_comprobante, documento_cliente)
             VALUES (?, ?, ?, ?) RETURNING id_venta',
            [$idEmpleado, $tipo, $numero, $documentoCliente]
        )->id_venta;
    }

    /**
     * precio_unitario NULL: el disparador pone el precio de lista o la promoción vigente,
     * congela el costo y descuenta el stock.
     */
    public function agregarLinea(int $idVenta, int $idLote, int $cantidad, ?float $precioManual): void
    {
        DB::insert(
            'INSERT INTO detalle_venta (id_venta, id_lote, cantidad, precio_unitario) VALUES (?, ?, ?, ?)',
            [$idVenta, $idLote, $cantidad, $precioManual]
        );
    }

    public function siguienteNumero(string $serie): string
    {
        // fn_siguiente_comprobante (07_tecnico.sql) cuenta todas las ventas,
        // aunque por la seguridad por filas el técnico solo vea las suyas.
        return DB::selectOne('SELECT fn_siguiente_comprobante(?) AS numero', [$serie])->numero;
    }

    /** Solo administrador. fecha_anulacion la pone el disparador; las unidades vuelven a sus lotes. */
    public function anular(int $id, int $idEmpleado, string $motivo): bool
    {
        return DB::update(
            "UPDATE venta SET estado = 'ANULADA', id_empleado_anula = ?, motivo_anulacion = ? WHERE id_venta = ?",
            [$idEmpleado, $motivo, $id]
        ) > 0;
    }
}
