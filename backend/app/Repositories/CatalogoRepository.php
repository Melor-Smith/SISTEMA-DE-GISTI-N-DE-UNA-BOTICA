<?php

namespace App\Repositories;

use App\Support\Datos;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Tablas simples del catálogo. Los nombres de tabla y columna salen de esta
 * lista fija; los valores siempre van como parámetros.
 */
class CatalogoRepository
{
    public const ENTIDADES = [
        'categorias' => ['tabla' => 'categoria', 'id' => 'id_categoria', 'campos' => ['nombre_categoria'], 'orden' => 'nombre_categoria'],
        'laboratorios' => ['tabla' => 'laboratorio', 'id' => 'id_laboratorio', 'campos' => ['nombre_laboratorio'], 'orden' => 'nombre_laboratorio'],
        'ubicaciones' => ['tabla' => 'ubicacion', 'id' => 'id_ubicacion', 'campos' => ['zona', 'estante'], 'orden' => 'zona, estante'],
        'proveedores' => ['tabla' => 'proveedor', 'id' => 'id_proveedor', 'campos' => ['ruc', 'razon_social'], 'orden' => 'razon_social'],
        'empleados' => ['tabla' => 'empleado', 'id' => 'id_empleado', 'campos' => ['dni', 'nombre_empleado', 'cargo'], 'orden' => 'nombre_empleado'],
    ];

    public function listar(string $entidad): array
    {
        $e = $this->definicion($entidad);

        return Datos::filas(DB::select("SELECT * FROM {$e['tabla']} ORDER BY {$e['orden']}"));
    }

    public function crear(string $entidad, array $datos): ?array
    {
        $e = $this->definicion($entidad);
        $campos = array_values(array_intersect($e['campos'], array_keys($datos)));
        $marcas = implode(', ', array_fill(0, count($campos), '?'));
        $sql = "INSERT INTO {$e['tabla']} (".implode(', ', $campos).") VALUES ({$marcas}) RETURNING *";

        return Datos::fila(DB::selectOne($sql, array_map(fn ($c) => $datos[$c], $campos)));
    }

    public function actualizar(string $entidad, int $id, array $datos): ?array
    {
        $e = $this->definicion($entidad);
        $campos = array_values(array_intersect($e['campos'], array_keys($datos)));
        if ($campos === []) {
            return Datos::fila(DB::selectOne("SELECT * FROM {$e['tabla']} WHERE {$e['id']} = ?", [$id]));
        }
        $set = implode(', ', array_map(fn ($c) => "{$c} = ?", $campos));
        $valores = [...array_map(fn ($c) => $datos[$c], $campos), $id];

        return Datos::fila(DB::selectOne("UPDATE {$e['tabla']} SET {$set} WHERE {$e['id']} = ? RETURNING *", $valores));
    }

    public function definicion(string $entidad): array
    {
        return self::ENTIDADES[$entidad] ?? throw new InvalidArgumentException("Entidad desconocida: {$entidad}");
    }
}
