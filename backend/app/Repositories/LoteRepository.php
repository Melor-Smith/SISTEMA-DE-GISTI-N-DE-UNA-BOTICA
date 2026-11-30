<?php

namespace App\Repositories;

use App\Support\Datos;
use Illuminate\Support\Facades\DB;

class LoteRepository
{
    /** Buscador de lotes (para el kárdex). */
    public function buscar(?string $texto): array
    {
        $like = $texto !== null ? '%'.$texto.'%' : null;

        return Datos::filas(DB::select(
            "SELECT l.id_lote, p.codigo_producto || '-' || l.numero_lote AS codigo_lote,
                    p.nombre_producto || COALESCE(' ' || p.concentracion, '') AS producto,
                    l.fecha_vencimiento, l.stock_actual
               FROM lote l JOIN producto p ON p.id_producto = l.id_producto
              WHERE (?::text IS NULL OR p.codigo_producto ILIKE ? OR p.nombre_producto ILIKE ? OR l.numero_lote ILIKE ?)
              ORDER BY p.nombre_producto, l.fecha_vencimiento
              LIMIT 50",
            [$like, $like, $like, $like]
        ));
    }

    /**
     * Lotes que se pueden ofrecer al vender: con stock y sin vencer, ordenados
     * para que el primero de cada producto sea el que vence antes (sugerido).
     */
    public function vendibles(?string $texto): array
    {
        $like = $texto !== null ? '%'.$texto.'%' : null;

        return Datos::filas(DB::select(
            "SELECT l.id_lote, p.codigo_producto || '-' || l.numero_lote AS codigo_lote, p.id_producto,
                    p.codigo_producto, p.nombre_producto || COALESCE(' ' || p.concentracion, '') AS producto,
                    l.fecha_vencimiento, l.stock_actual, p.precio_venta AS precio_lista,
                    ROW_NUMBER() OVER (PARTITION BY p.id_producto ORDER BY l.fecha_vencimiento) = 1 AS sugerido
               FROM lote l JOIN producto p ON p.id_producto = l.id_producto
              WHERE l.stock_actual > 0 AND l.fecha_vencimiento >= CURRENT_DATE
                AND (?::text IS NULL OR p.codigo_producto ILIKE ? OR p.nombre_producto ILIKE ? OR l.numero_lote ILIKE ?)
              ORDER BY p.nombre_producto, l.fecha_vencimiento
              LIMIT 50",
            [$like, $like, $like, $like]
        ));
    }

    public function kardex(string $codigoLote): array
    {
        return Datos::filas(DB::select(
            'SELECT fecha, operacion, documento, proveedor, entrada, salida, saldo, responsable, motivo
               FROM v_kardex WHERE codigo_lote = ? ORDER BY fecha, saldo DESC',
            [$codigoLote]
        ));
    }

    public function porId(int $id): ?array
    {
        return Datos::fila(DB::selectOne(
            "SELECT l.id_lote, l.id_producto, l.numero_lote, p.codigo_producto || '-' || l.numero_lote AS codigo_lote,
                    l.fecha_vencimiento, l.stock_actual
               FROM lote l JOIN producto p ON p.id_producto = l.id_producto WHERE l.id_lote = ?",
            [$id]
        ));
    }

    public function porProductoYNumero(int $idProducto, string $numeroLote): ?array
    {
        return Datos::fila(DB::selectOne(
            'SELECT id_lote, id_producto, numero_lote, fecha_vencimiento FROM lote WHERE id_producto = ? AND numero_lote = ?',
            [$idProducto, $numeroLote]
        ));
    }

    /** El lote nace con stock 0 (disparador trg_lote_nace_en_cero). */
    public function crear(int $idProducto, string $numeroLote, string $fechaVencimiento): int
    {
        return (int) DB::selectOne(
            'INSERT INTO lote (id_producto, numero_lote, fecha_vencimiento) VALUES (?, ?, ?) RETURNING id_lote',
            [$idProducto, $numeroLote, $fechaVencimiento]
        )->id_lote;
    }

    /** Solo administrador. El cambio queda en historial_vencimiento (06_mejoras.sql). */
    public function cambiarVencimiento(int $id, string $fecha): bool
    {
        return DB::update('UPDATE lote SET fecha_vencimiento = ? WHERE id_lote = ?', [$fecha, $id]) > 0;
    }

    public function historialDeVencimiento(int $id): array
    {
        return Datos::filas(DB::select(
            'SELECT h.fecha_cambio, h.fecha_anterior, h.fecha_nueva, e.nombre_empleado AS responsable
               FROM historial_vencimiento h LEFT JOIN empleado e ON e.id_empleado = h.id_empleado
              WHERE h.id_lote = ? ORDER BY h.id_historial_venc DESC',
            [$id]
        ));
    }
}
