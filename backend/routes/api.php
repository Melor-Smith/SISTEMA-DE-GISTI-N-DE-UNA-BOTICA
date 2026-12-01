<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogoController;
use App\Http\Controllers\Api\InicioController;
use App\Http\Controllers\Api\ProductoController;
use App\Http\Controllers\Api\PromocionController;
use App\Http\Controllers\Api\RecepcionController;
use App\Http\Controllers\Api\ReporteController;
use App\Http\Controllers\Api\UsuarioController;
use App\Http\Controllers\Api\VentaController;
use App\Repositories\CatalogoRepository;
use Illuminate\Support\Facades\Route;

/*
| API de la Botica Brisas (prefijo /api).
| Antes del login, el frontend pide GET /sanctum/csrf-cookie y luego envía
| el encabezado X-XSRF-TOKEN en cada POST, PUT o DELETE.
*/

// ---------- Públicas ----------
Route::get('/salud', [InicioController::class, 'salud']);
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

// ---------- Con sesión (administrador y técnico) ----------
Route::middleware(['auth:sanctum', 'cuenta.activa'])->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/sesion', [AuthController::class, 'sesion']);

    Route::get('/inicio', [InicioController::class, 'index']);
    Route::get('/catalogo', [CatalogoController::class, 'todo']);

    Route::get('/productos', [ProductoController::class, 'index']);
    Route::get('/productos/{id}', [ProductoController::class, 'show'])->whereNumber('id');

    Route::get('/lotes', [ProductoController::class, 'buscarLotes']);
    Route::get('/lotes/vendibles', [ProductoController::class, 'lotesVendibles']);
    Route::get('/lotes/{codigoLote}/kardex', [ProductoController::class, 'kardex']);

    Route::get('/ventas', [VentaController::class, 'index']);
    Route::get('/ventas/siguiente-numero', [VentaController::class, 'siguienteNumero']);
    Route::get('/ventas/{id}', [VentaController::class, 'show'])->whereNumber('id');
    // Las ventas las registra el técnico: su nombre queda como quien atendió.
    Route::post('/ventas', [VentaController::class, 'store'])->middleware('rol:RECEPCIONISTA');

    Route::get('/recepciones', [RecepcionController::class, 'index']);
    Route::get('/recepciones/{id}', [RecepcionController::class, 'show'])->whereNumber('id');
    Route::post('/recepciones', [RecepcionController::class, 'store']);

    Route::get('/promociones/vigentes', [PromocionController::class, 'vigentes']);

    // Bajas y ajustes (la devolución al proveedor la limita la base al administrador)
    Route::post('/movimientos', [RecepcionController::class, 'registrarMovimiento']);
    Route::post('/proveedores', [CatalogoController::class, 'crearProveedor']);

    // ---------- Solo administrador (rol DUENO) ----------
    Route::middleware('rol:DUENO')->group(function () {
        $entidades = array_keys(CatalogoRepository::ENTIDADES);
        Route::get('/catalogo/{entidad}', [CatalogoController::class, 'index'])->whereIn('entidad', $entidades);
        Route::post('/catalogo/{entidad}', [CatalogoController::class, 'store'])->whereIn('entidad', $entidades);
        Route::put('/catalogo/{entidad}/{id}', [CatalogoController::class, 'update'])->whereIn('entidad', $entidades)->whereNumber('id');

        Route::post('/productos', [ProductoController::class, 'store']);
        Route::put('/productos/{id}', [ProductoController::class, 'update'])->whereNumber('id');
        Route::get('/productos/{id}/precios', [ProductoController::class, 'precios'])->whereNumber('id');
        Route::put('/lotes/{id}/vencimiento', [ProductoController::class, 'cambiarVencimiento'])->whereNumber('id');

        Route::post('/ventas/{id}/anular', [VentaController::class, 'anular'])->whereNumber('id');

        Route::get('/recepciones/{id}/devolvibles', [RecepcionController::class, 'devolvibles'])->whereNumber('id');
        Route::get('/movimientos', [RecepcionController::class, 'movimientos']);

        Route::get('/promociones', [PromocionController::class, 'index']);
        Route::post('/promociones', [PromocionController::class, 'store']);
        Route::put('/promociones/{id}', [PromocionController::class, 'update'])->whereNumber('id');
        Route::post('/promociones/{id}/cancelar', [PromocionController::class, 'cancelar'])->whereNumber('id');

        Route::get('/usuarios', [UsuarioController::class, 'index']);
        Route::post('/usuarios', [UsuarioController::class, 'store']);
        Route::put('/usuarios/{id}', [UsuarioController::class, 'update'])->whereNumber('id');
        Route::put('/usuarios/{id}/clave', [UsuarioController::class, 'cambiarClave'])->whereNumber('id');

        Route::prefix('reportes')->group(function () {
            Route::get('/mensual', [ReporteController::class, 'mensual']);
            Route::get('/anual', [ReporteController::class, 'anual']);
            Route::get('/productos', [ReporteController::class, 'productos']);
            Route::get('/promociones', [ReporteController::class, 'promociones']);
            Route::get('/ventas', [ReporteController::class, 'ventas']);
            Route::get('/valorizacion', [ReporteController::class, 'valorizacion']);
            Route::get('/proveedores', [ReporteController::class, 'proveedores']);
            Route::get('/historial-precios', [ReporteController::class, 'historialPrecios']);
            Route::get('/historial-vencimientos', [ReporteController::class, 'historialVencimientos']);
        });

        Route::get('/cierres', [ReporteController::class, 'cierres']);
        Route::get('/cierres/vista-previa', [ReporteController::class, 'vistaPreviaCierre']);
        Route::post('/cierres', [ReporteController::class, 'cerrarMes']);
    });
});
