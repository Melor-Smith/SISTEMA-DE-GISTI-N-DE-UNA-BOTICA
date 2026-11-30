<?php

use App\Http\Middleware\CuentaActiva;
use App\Http\Middleware\VerificarRol;
use App\Support\BaseDatos\TraductorErroresBD;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // SPA con cookies de sesión: Sanctum agrega sesión y protección CSRF a /api
        // para las peticiones que vienen de los dominios de SANCTUM_STATEFUL_DOMAINS.
        $middleware->statefulApi();

        $middleware->alias([
            'rol' => VerificarRol::class,
            'cuenta.activa' => CuentaActiva::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $esApi = fn (Request $request) => $request->is('api/*') || $request->expectsJson();

        // Errores de PostgreSQL: el mensaje de la base llega al usuario.
        $exceptions->render(function (QueryException $e, Request $request) use ($esApi) {
            if (! $esApi($request)) {
                return null;
            }
            [$estado, $cuerpo] = app(TraductorErroresBD::class)->traducir($e);
            if ($estado === 500) {
                report($e);
            }

            return response()->json($cuerpo, $estado);
        });

        $exceptions->render(function (ValidationException $e, Request $request) use ($esApi) {
            return $esApi($request)
                ? response()->json(['mensaje' => $e->validator->errors()->first(), 'errores' => $e->errors()], 422)
                : null;
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($esApi) {
            return $esApi($request) ? response()->json(['mensaje' => 'Inicie sesión para continuar.'], 401) : null;
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($esApi) {
            if (! $esApi($request)) {
                return null;
            }
            $mensaje = match ($e->getStatusCode()) {
                403 => 'No tiene permiso para esta operación.',
                404 => 'No se encontró el recurso solicitado.',
                405 => 'Método no permitido para esta ruta.',
                419 => 'La sesión expiró o falta el token CSRF. Pida GET /sanctum/csrf-cookie y vuelva a intentar.',
                429 => 'Demasiados intentos. Espere un momento y vuelva a intentar.',
                default => $e->getMessage() ?: 'Error en la petición.',
            };

            return response()->json(['mensaje' => $mensaje], $e->getStatusCode(), $e->getHeaders());
        });
    })->create();
