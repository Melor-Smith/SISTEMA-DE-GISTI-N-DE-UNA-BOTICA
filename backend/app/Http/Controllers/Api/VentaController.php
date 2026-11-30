<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AnularVentaRequest;
use App\Http\Requests\RegistrarVentaRequest;
use App\Services\VentaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VentaController extends Controller
{
    public function __construct(private readonly VentaService $ventas) {}

    public function index(Request $request): JsonResponse
    {
        $f = $request->validate([
            'desde' => 'nullable|date_format:Y-m-d',
            'hasta' => 'nullable|date_format:Y-m-d',
            'estado' => 'nullable|in:EMITIDA,ANULADA',
        ]);

        return response()->json($this->ventas->listar($f['desde'] ?? null, $f['hasta'] ?? null, $f['estado'] ?? null));
    }

    public function show(int $id): JsonResponse
    {
        return response()->json($this->ventas->detalle($id));
    }

    public function siguienteNumero(Request $request): JsonResponse
    {
        $tipo = $request->validate(['tipo' => 'required|in:BOLETA,FACTURA'])['tipo'];

        return response()->json(['tipo' => $tipo, 'numero_comprobante' => $this->ventas->siguienteNumero($tipo)]);
    }

    public function store(RegistrarVentaRequest $request): JsonResponse
    {
        return response()->json($this->ventas->registrar($request->validated()), 201);
    }

    public function anular(AnularVentaRequest $request, int $id): JsonResponse
    {
        return response()->json($this->ventas->anular($id, $request->validated('motivo')));
    }
}
