<?php

namespace App\Repositories;

use App\Support\Datos;
use Illuminate\Support\Facades\DB;

/** Solo administrador (el vendedor no tiene permisos sobre movimiento_inventario). */
class MovimientoRepository
{
    public function listar(?int $idLote): array
    {
        return Datos::filas(DB::select(
            "SELECT m.id_movimiento, m.fecha_movimiento, m.tipo_movimiento, m.cantidad, m.motivo,
                    p.codigo_producto || '-' || l.numero_lote AS codigo_lote, e.nombre_empleado AS responsable,
                    r.numero_documento AS recepcion_origen
               FROM movimiento_inventario m
               JOIN lote l     ON l.id_lote = m.id_lote
               JOIN producto p ON p.id_producto = l.id_producto
               JOIN empleado e ON e.id_empleado = m.id_empleado
               LEFT JOIN recepcion r ON r.id_recepcion = m.id_recepcion
              WHERE (?::int IS NULL OR m.id_lote = ?)
              ORDER BY m.fecha_movimiento DESC
              LIMIT 200",
            [$idLote, $idLote]
        ));
    }

    /** La fecha la pone la base; el disparador valida y actualiza el stock. */
    public function crear(int $idLote, int $idEmpleado, ?int $idRecepcion, string $tipo, int $cantidad, string $motivo): int
    {
        return (int) DB::selectOne(
            'INSERT INTO movimiento_inventario (id_lote, id_empleado, id_recepcion, tipo_movimiento, cantidad, motivo)
             VALUES (?, ?, ?, ?, ?, ?) RETURNING id_movimiento',
            [$idLote, $idEmpleado, $idRecepcion, $tipo, $cantidad, $motivo]
        )->id_movimiento;
    }
}
