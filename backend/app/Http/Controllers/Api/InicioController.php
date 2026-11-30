<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\InicioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class InicioController extends Controller
{
    public function __construct(private readonly InicioService $inicio) {}

    public function index(): JsonResponse
    {
        return response()->json($this->inicio->resumen());
    }

    /** Salud del servicio y de la conexión (sin sesión). */
    public function salud(): JsonResponse
    {
        $bd = DB::selectOne("SELECT current_database() AS base, current_setting('TimeZone') AS zona, now()::text AS hora");

        return response()->json(['estado' => 'ok', 'base_de_datos' => $bd->base, 'zona_horaria' => $bd->zona, 'hora' => $bd->hora]);
    }
}
