<?php

namespace App\Repositories;

use App\Support\Datos;
use Illuminate\Support\Facades\DB;

class PromocionRepository
{
    public function vigentes(): array
    {
        return Datos::filas(DB::select('SELECT * FROM v_promociones_vigentes ORDER BY fecha_fin, nombre'));
    }

    /** Solo administrador. El alcance llega como JSON desde PostgreSQL. */
    public function listar(?int $id = null): array
    {
        $filas = Datos::filas(DB::select(
            "SELECT pr.id_promocion, pr.nombre, pr.tipo_descuento, pr.valor, pr.fecha_inicio, pr.fecha_fin, pr.estado,
                    pr.fecha_registro, e.nombre_empleado AS creado_por,
                    (pr.estado = 'ACTIVA' AND CURRENT_DATE BETWEEN pr.fecha_inicio AND pr.fecha_fin) AS vigente,
                    COALESCE(json_agg(json_build_object(
                        'tipo', CASE WHEN a.id_categoria IS NOT NULL THEN 'CATEGORIA' ELSE 'PRODUCTO' END,
                        'id', COALESCE(a.id_categoria, a.id_producto),
                        'nombre', COALESCE(c.nombre_categoria, p.codigo_producto || ' ' || p.nombre_producto))
                        ORDER BY a.id_alcance) FILTER (WHERE a.id_alcance IS NOT NULL), '[]') AS alcance
               FROM promocion pr
               JOIN empleado e ON e.id_empleado = pr.id_empleado
               LEFT JOIN promocion_alcance a ON a.id_promocion = pr.id_promocion
               LEFT JOIN categoria c ON c.id_categoria = a.id_categoria
               LEFT JOIN producto p  ON p.id_producto = a.id_producto
              WHERE (?::int IS NULL OR pr.id_promocion = ?)
              GROUP BY pr.id_promocion, e.nombre_empleado
              ORDER BY pr.fecha_inicio DESC, pr.id_promocion DESC",
            [$id, $id]
        ));

        return array_map(function (array $f) {
            $f['alcance'] = json_decode($f['alcance'], true);

            return $f;
        }, $filas);
    }

    public function crear(string $nombre, string $tipo, float $valor, string $inicio, string $fin, int $idEmpleado): int
    {
        return (int) DB::selectOne(
            'INSERT INTO promocion (nombre, tipo_descuento, valor, fecha_inicio, fecha_fin, id_empleado)
             VALUES (?, ?, ?, ?, ?, ?) RETURNING id_promocion',
            [$nombre, $tipo, $valor, $inicio, $fin, $idEmpleado]
        )->id_promocion;
    }

    public function agregarAlcance(int $idPromocion, ?int $idCategoria, ?int $idProducto): void
    {
        DB::insert('INSERT INTO promocion_alcance (id_promocion, id_categoria, id_producto) VALUES (?, ?, ?)',
            [$idPromocion, $idCategoria, $idProducto]);
    }

    /** Solo se pueden cambiar el nombre y la fecha de fin (04_roles.sql). */
    public function actualizar(int $id, array $datos): bool
    {
        $campos = array_values(array_intersect(['nombre', 'fecha_fin'], array_keys($datos)));
        if ($campos === []) {
            return true;
        }
        $set = implode(', ', array_map(fn ($c) => "{$c} = ?", $campos));

        return DB::update("UPDATE promocion SET {$set} WHERE id_promocion = ?",
            [...array_map(fn ($c) => $datos[$c], $campos), $id]) > 0;
    }

    public function cancelar(int $id): bool
    {
        return DB::update("UPDATE promocion SET estado = 'CANCELADA' WHERE id_promocion = ? AND estado = 'ACTIVA'", [$id]) > 0;
    }
}
