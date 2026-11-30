<?php

namespace App\Support\BaseDatos;

use App\Enums\Rol;
use App\Exceptions\ApiException;
use App\Models\Usuario;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Ejecuta el trabajo de cada petición dentro de una transacción de PostgreSQL
 * con el rol del usuario autenticado.
 *
 * La aplicación se conecta como app_web (NOINHERIT): por sí solo no tiene
 * permisos. En cada transacción toma el rol que corresponde con SET LOCAL ROLE
 * (dura solo hasta el COMMIT o el ROLLBACK, así el pool no hereda el rol) y
 * deja el empleado de la sesión en botica.id_empleado, que leen los disparadores
 * de historial (db/06_mejoras.sql). Así es PostgreSQL quien decide qué puede
 * hacer cada rol, aunque la aplicación tenga un error.
 */
final class ContextoBaseDatos
{
    public function ejecutar(callable $trabajo): mixed
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if ($usuario === null) {
            throw new ApiException(401, 'Inicie sesión para continuar.');
        }

        return $this->ejecutarComo(Rol::from($usuario->rol), (int) $usuario->id_empleado, $trabajo);
    }

    public function ejecutarComo(Rol $rol, int $idEmpleado, callable $trabajo): mixed
    {
        return DB::transaction(function () use ($rol, $idEmpleado, $trabajo) {
            // El nombre del rol sale del enum, nunca de lo que envía el usuario.
            DB::unprepared('SET LOCAL ROLE '.$rol->rolBaseDatos());
            DB::select("SELECT set_config('botica.id_empleado', ?, true)", [(string) $idEmpleado]);

            return $trabajo();
        });
    }
}
