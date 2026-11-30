<?php

use Illuminate\Support\Facades\Route;

/*
| /          -> la aplicación web
| /app/...   -> el frontend Vue: cualquier ruta interna devuelve su index.html,
|               compilado en public/recursos-app (ver frontend/vite.config.js)
| /api-info  -> página técnica: estado de la API, rutas por rol y probador
*/

Route::redirect('/', '/app');

Route::get('/app/{ruta?}', function () {
    $indice = public_path('recursos-app/index.html');
    if (! file_exists($indice)) {
        return response(
            '<h2 style="font-family:sans-serif">Falta compilar el frontend</h2>'.
            '<p style="font-family:sans-serif">Ejecute <code>cd frontend &amp;&amp; npm install &amp;&amp; npm run build</code> '.
            'y recargue. La API sigue disponible en <a href="/api-info">/api-info</a>.</p>',
            503
        );
    }

    return response()->file($indice, ['Cache-Control' => 'no-cache']);
})->where('ruta', '.*');

Route::get('/api-info', function () {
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
