<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegistrarMovimientoRequest;
use App\Http\Requests\RegistrarRecepcionRequest;
use App\Services\MovimientoService;
use App\Services\RecepcionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RecepcionController extends Controller
{
    public function __construct(
        private readonly RecepcionService $recepciones,
        private readonly MovimientoService $movimientos,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json($this->recepciones->listar());
    }

    public function show(int $id): JsonResponse
    {
        return response()->json($this->recepciones->detalle($id));
    }

    public function store(RegistrarRecepcionRequest $request): JsonResponse
    {
        return response()->json($this->recepciones->registrar($request->validated()), 201);
    }

    public function devolvibles(int $id): JsonResponse
    {
        return response()->json($this->recepciones->devolvibles($id));
    }

    // ---------- Movimientos (bajas, devoluciones y ajustes) ----------

    public function movimientos(Request $request): JsonResponse
    {
        $idLote = $request->validate(['id_lote' => 'nullable|integer'])['id_lote'] ?? null;

        return response()->json($this->movimientos->listar($idLote !== null ? (int) $idLote : null));
    }

    public function registrarMovimiento(RegistrarMovimientoRequest $request): JsonResponse
    {
        return response()->json($this->movimientos->registrar($request->validated()), 201);
    }
}
