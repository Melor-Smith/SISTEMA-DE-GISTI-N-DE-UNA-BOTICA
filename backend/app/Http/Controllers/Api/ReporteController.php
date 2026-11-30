<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CerrarMesRequest;
use App\Services\ReporteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReporteController extends Controller
{
    public function __construct(private readonly ReporteService $reportes) {}

    private function rango(Request $request): array
    {
        $f = $request->validate(['desde' => 'nullable|date_format:Y-m-d', 'hasta' => 'nullable|date_format:Y-m-d']);

        return [$f['desde'] ?? null, $f['hasta'] ?? null];
    }

    public function mensual(Request $request): JsonResponse
    {
        $anio = $request->validate(['anio' => 'nullable|integer'])['anio'] ?? null;

        return response()->json($this->reportes->mensual($anio !== null ? (int) $anio : null));
    }

    public function anual(): JsonResponse
    {
        return response()->json($this->reportes->anual());
    }

    public function productos(Request $request): JsonResponse
    {
        return response()->json($this->reportes->porProducto(...$this->rango($request)));
    }

    public function promociones(): JsonResponse
    {
        return response()->json($this->reportes->porPromocion());
    }

    public function ventas(Request $request): JsonResponse
    {
        return response()->json($this->reportes->ventas(...$this->rango($request)));
    }

    public function valorizacion(): JsonResponse
    {
        return response()->json($this->reportes->valorizacion());
    }

    public function proveedores(): JsonResponse
    {
        return response()->json($this->reportes->proveedores());
    }

    public function historialPrecios(): JsonResponse
    {
        return response()->json($this->reportes->historialDePrecios());
    }

    public function historialVencimientos(): JsonResponse
    {
        return response()->json($this->reportes->historialDeVencimientos());
    }

    // ---------- Cierre de mes ----------

    public function cierres(): JsonResponse
    {
        return response()->json($this->reportes->cierres());
    }

    public function vistaPreviaCierre(Request $request): JsonResponse
    {
        $f = $request->validate(['anio' => 'required|integer', 'mes' => 'required|integer|between:1,12']);

        return response()->json($this->reportes->vistaPreviaCierre((int) $f['anio'], (int) $f['mes']));
    }

    public function cerrarMes(CerrarMesRequest $request): JsonResponse
    {
        return response()->json($this->reportes->cerrarMes((int) $request->validated('anio'), (int) $request->validated('mes')), 201);
    }
}
