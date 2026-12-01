<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Repositories\CatalogoRepository;
use App\Repositories\UsuarioRepository;
use App\Support\BaseDatos\ContextoBaseDatos;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/** Cuentas de usuario: solo administrador. Las contraseñas se guardan con bcrypt. */
class UsuarioService
{
    public function __construct(
        private readonly ContextoBaseDatos $bd,
        private readonly UsuarioRepository $usuarios,
        private readonly CatalogoRepository $catalogo,
    ) {}

    public function listar(): array
    {
        return $this->bd->ejecutar(fn () => $this->usuarios->listar());
    }

    public function crear(array $datos): array
    {
        $hash = Hash::make($datos['clave']);

        // Empleado y cuenta en una sola transacción: si falla la cuenta, no queda el empleado suelto.
        return $this->bd->ejecutar(function () use ($datos, $hash) {
            $idEmpleado = ! empty($datos['empleado'])
                ? (int) $this->catalogo->crear('empleados', $datos['empleado'])['id_empleado']
                : (int) $datos['id_empleado'];
            $id = $this->usuarios->crear($idEmpleado, $datos['usuario'], $hash, $datos['rol']);

            return $this->usuarios->porId($id);
        });
    }

    public function actualizar(int $id, array $datos): array
    {
        // Evita que el administrador se quede sin acceso por error.
        if ($id === (int) Auth::id() && (array_key_exists('activo', $datos) && ! $datos['activo']
                || (isset($datos['rol']) && $datos['rol'] !== Auth::user()->rol))) {
            throw new ApiException(422, 'No puede desactivar su propia cuenta ni quitarse el rol de administrador.');
        }

        return $this->bd->ejecutar(function () use ($id, $datos) {
            if (! $this->usuarios->actualizar($id, $datos)) {
                throw ApiException::noEncontrado('el usuario');
            }

            return $this->usuarios->porId($id);
        });
    }

    public function cambiarClave(int $id, string $clave): void
    {
        $hash = Hash::make($clave);
        $this->bd->ejecutar(function () use ($id, $hash) {
            if (! $this->usuarios->cambiarClave($id, $hash)) {
                throw ApiException::noEncontrado('el usuario');
            }
        });
    }
}
