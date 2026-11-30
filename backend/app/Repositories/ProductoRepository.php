<?php

namespace App\Repositories;

use App\Support\Datos;
use Illuminate\Support\Facades\DB;

class ProductoRepository
{
    /** Columnas que el administrador puede cambiar (costo_promedio nunca: lo calcula la base). */
    public const EDITABLES = ['id_categoria', 'id_ubicacion', 'id_laboratorio', 'nombre_producto', 'concentracion',
        'forma_farmaceutica', 'tipo_empaque', 'unidades_por_empaque', 'precio_venta', 'stock_minimo', 'margen_objetivo'];

    public const AL_CREAR = ['id_categoria', 'id_ubicacion', 'id_laboratorio', 'codigo_producto', 'nombre_producto',
        'concentracion', 'forma_farmaceutica', 'tipo_empaque', 'unidades_por_empaque', 'registro_sanitario',
        'precio_venta', 'stock_minimo', 'margen_objetivo'];

    /**
     * El vendedor no tiene permiso sobre costo_promedio ni margen_objetivo:
     * si la consulta los pidiera, PostgreSQL la rechazaría.
     */
    private function columnas(bool $verCostos): string
    {
        $costos = $verCostos ? 'p.costo_promedio, p.margen_objetivo,' : '';

        return "p.id_producto, p.codigo_producto, p.nombre_producto, p.concentracion, p.forma_farmaceutica,
                p.tipo_empaque, p.unidades_por_empaque, p.registro_sanitario, p.precio_venta, p.stock_minimo, {$costos}
                p.id_categoria, c.nombre_categoria, p.id_ubicacion, u.zona || ' - ' || u.estante AS ubicacion,
                p.id_laboratorio, la.nombre_laboratorio, s.stock_total, s.stock_vendible, s.estado";
    }

    private function desde(): string
    {
        return 'FROM producto p
                JOIN categoria c    ON c.id_categoria = p.id_categoria
                JOIN ubicacion u    ON u.id_ubicacion = p.id_ubicacion
                JOIN laboratorio la ON la.id_laboratorio = p.id_laboratorio
                JOIN v_stock_producto s ON s.codigo_producto = p.codigo_producto';
    }

    public function listar(?string $texto, ?int $idCategoria, ?int $idUbicacion, bool $verCostos): array
    {
        $like = $texto !== null ? '%'.$texto.'%' : null;

        return Datos::filas(DB::select(
            "SELECT {$this->columnas($verCostos)} {$this->desde()}
              WHERE (?::text IS NULL OR p.codigo_producto ILIKE ? OR p.nombre_producto ILIKE ?)
                AND (?::int IS NULL OR p.id_categoria = ?)
                AND (?::int IS NULL OR p.id_ubicacion = ?)
              ORDER BY p.nombre_producto, p.concentracion",
            [$like, $like, $like, $idCategoria, $idCategoria, $idUbicacion, $idUbicacion]
        ));
    }

    public function porId(int $id, bool $verCostos): ?array
    {
        return Datos::fila(DB::selectOne(
            "SELECT {$this->columnas($verCostos)} {$this->desde()} WHERE p.id_producto = ?", [$id]
        ));
    }

    public function lotes(int $idProducto): array
    {
        return Datos::filas(DB::select(
            "SELECT l.id_lote, l.numero_lote, p.codigo_producto || '-' || l.numero_lote AS codigo_lote,
                    l.fecha_vencimiento, l.stock_actual, l.fecha_vencimiento < CURRENT_DATE AS vencido
               FROM lote l JOIN producto p ON p.id_producto = l.id_producto
              WHERE l.id_producto = ?
              ORDER BY l.fecha_vencimiento",
            [$idProducto]
        ));
    }

    public function crear(array $datos): int
    {
        $campos = array_values(array_intersect(self::AL_CREAR, array_keys($datos)));
        $marcas = implode(', ', array_fill(0, count($campos), '?'));
        $fila = DB::selectOne(
            'INSERT INTO producto ('.implode(', ', $campos).") VALUES ({$marcas}) RETURNING id_producto",
            array_map(fn ($c) => $datos[$c], $campos)
        );

        return (int) $fila->id_producto;
    }

    public function actualizar(int $id, array $datos): bool
    {
        $campos = array_values(array_intersect(self::EDITABLES, array_keys($datos)));
        if ($campos === []) {
            return true;
        }
        $set = implode(', ', array_map(fn ($c) => "{$c} = ?", $campos));

        return DB::update("UPDATE producto SET {$set} WHERE id_producto = ?",
            [...array_map(fn ($c) => $datos[$c], $campos), $id]) > 0;
    }

    public function historialDePrecios(int $idProducto): array
    {
        return Datos::filas(DB::select(
            'SELECT h.fecha_cambio, h.precio_anterior, h.precio_nuevo, ROUND(h.costo_promedio, 2) AS costo_promedio,
                    h.origen, e.nombre_empleado AS responsable
               FROM historial_precio h LEFT JOIN empleado e ON e.id_empleado = h.id_empleado
              WHERE h.id_producto = ?
              ORDER BY h.id_historial DESC',
            [$idProducto]
        ));
    }
}
