<?php

namespace App\Repositories;

use App\Support\Datos;
use Illuminate\Support\Facades\DB;

/** Solo administrador. Nunca devuelve clave_hash. */
class UsuarioRepository
{
    private const COLUMNAS = 'u.id_usuario, u.usuario, u.rol, u.activo, e.id_empleado, e.dni, e.nombre_empleado, e.cargo';

    public function listar(): array
    {
        return Datos::filas(DB::select(
            'SELECT '.self::COLUMNAS.' FROM usuario u JOIN empleado e ON e.id_empleado = u.id_empleado ORDER BY u.usuario'
        ));
    }

    public function porId(int $id): ?array
    {
        return Datos::fila(DB::selectOne(
            'SELECT '.self::COLUMNAS.' FROM usuario u JOIN empleado e ON e.id_empleado = u.id_empleado WHERE u.id_usuario = ?',
            [$id]
        ));
    }

    public function crear(int $idEmpleado, string $usuario, string $claveHash, string $rol): int
    {
        return (int) DB::selectOne(
            'INSERT INTO usuario (id_empleado, usuario, clave_hash, rol) VALUES (?, ?, ?, ?) RETURNING id_usuario',
            [$idEmpleado, $usuario, $claveHash, $rol]
        )->id_usuario;
    }

    public function actualizar(int $id, array $datos): bool
    {
        $campos = array_values(array_intersect(['rol', 'activo'], array_keys($datos)));
        if ($campos === []) {
            return true;
        }
        $set = implode(', ', array_map(fn ($c) => "{$c} = ?", $campos));
        $valores = array_map(fn ($c) => $c === 'activo' ? ($datos[$c] ? 'true' : 'false') : $datos[$c], $campos);

        return DB::update("UPDATE usuario SET {$set} WHERE id_usuario = ?", [...$valores, $id]) > 0;
    }

    public function cambiarClave(int $id, string $claveHash): bool
    {
        return DB::update('UPDATE usuario SET clave_hash = ? WHERE id_usuario = ?', [$claveHash, $id]) > 0;
    }

    public function cambiarClavePorNombre(string $usuario, string $claveHash): bool
    {
        return DB::update('UPDATE usuario SET clave_hash = ? WHERE usuario = ?', [$claveHash, $usuario]) > 0;
    }
}
