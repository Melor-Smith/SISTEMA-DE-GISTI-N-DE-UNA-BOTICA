<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Corta temprano lo que un rol no puede hacer (uso: ->middleware('rol:DUENO')).
 * Es solo una primera barrera: PostgreSQL rechaza igual la operación por permisos.
 */
class VerificarRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->user();
        if ($usuario === null || ! in_array($usuario->rol, $roles, true)) {
            throw new ApiException(403, $roles === ['RECEPCIONISTA']
                ? 'Esta operación la registra el personal técnico con su propia cuenta.'
                : 'Esta opción es solo para el administrador.');
        }

        return $next($request);
    }
}
