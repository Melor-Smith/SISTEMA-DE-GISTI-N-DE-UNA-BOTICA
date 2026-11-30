<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Usuario;
use App\Repositories\EmpleadoRepository;
use App\Support\BaseDatos\ContextoBaseDatos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthService
{
    public function __construct(
        private readonly ContextoBaseDatos $bd,
        private readonly EmpleadoRepository $empleados,
    ) {}

    /**
     * Valida usuario y contraseña (bcrypt) contra la tabla usuario y abre la sesión.
     * El mensaje es el mismo si el usuario no existe, está inactivo o la clave
     * no coincide, para no revelar qué cuentas existen.
     */
    public function iniciarSesion(string $usuario, string $clave, Request $request): array
    {
        $ok = Auth::guard('web')->attempt(['usuario' => $usuario, 'password' => $clave, 'activo' => true]);
        if (! $ok) {
            throw new ApiException(401, 'Usuario o contraseña incorrectos.');
        }
        $request->session()->regenerate();

        return $this->perfil();
    }

    public function cerrarSesion(Request $request): void
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    /** Datos de la sesión para la cabecera y el menú del frontend. */
    public function perfil(): array
    {
        /** @var Usuario $u */
        $u = Auth::user();
        $empleado = $this->bd->ejecutar(fn () => $this->empleados->datosDeSesion($u->id_empleado));
        $rol = $u->rolEnum();

        return [
            'id_usuario' => $u->id_usuario,
            'usuario' => $u->usuario,
            'rol' => $rol->value,
            'rol_etiqueta' => $rol->etiqueta(),
            'id_empleado' => $u->id_empleado,
            'nombre' => $empleado['nombre_empleado'] ?? null,
            'cargo' => $empleado['cargo'] ?? null,
            'pantallas' => $rol->pantallas(),
        ];
    }
}
