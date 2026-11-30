<?php

use Illuminate\Support\Facades\Route;

/*
| Página de inicio del backend: estado de la API, rutas por rol y, solo en
| desarrollo (APP_ENV=local), un probador para iniciar sesión con las
| cuentas de prueba y ver las respuestas reales.
*/
Route::get('/', function () {
    $rutas = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($r) => str_starts_with($r->uri(), 'api/'))
        ->map(function ($r) {
            $middleware = $r->gatherMiddleware();
            $acceso = match (true) {
                in_array('rol:DUENO', $middleware, true) => 'Administrador',
                in_array('auth:sanctum', $middleware, true) => 'Ambos roles',
                default => 'Pública',
            };

            return [
                'metodo' => implode(', ', array_diff($r->methods(), ['HEAD'])),
                'uri' => '/'.$r->uri(),
                'acceso' => $acceso,
            ];
        })
        ->sortBy(fn ($r) => [array_search($r['acceso'], ['Pública', 'Ambos roles', 'Administrador']), $r['uri']])
        ->groupBy('acceso');

    return view('api-inicio', [
        'rutas' => $rutas,
        'total' => $rutas->flatten(1)->count(),
        'probador' => app()->environment('local'),
    ]);
});
