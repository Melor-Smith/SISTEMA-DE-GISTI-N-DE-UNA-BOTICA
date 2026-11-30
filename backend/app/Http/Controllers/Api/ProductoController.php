<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActualizarProductoRequest;
use App\Http\Requests\CambiarVencimientoRequest;
use App\Http\Requests\CrearProductoRequest;
use App\Services\LoteService;
use App\Services\ProductoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductoController extends Controller
{
    public function __construct(
        private readonly ProductoService $productos,
        private readonly LoteService $lotes,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filtros = $request->validate([
            'q' => 'nullable|string|max:100',
            'id_categoria' => 'nullable|integer',
            'id_ubicacion' => 'nullable|integer',
        ]);

        return response()->json($this->productos->listar(
            $filtros['q'] ?? null,
            isset($filtros['id_categoria']) ? (int) $filtros['id_categoria'] : null,
            isset($filtros['id_ubicacion']) ? (int) $filtros['id_ubicacion'] : null,
        ));
    }

    public function show(int $id): JsonResponse
    {
        return response()->json($this->productos->detalle($id));
    }

    public function store(CrearProductoRequest $request): JsonResponse
    {
        return response()->json($this->productos->crear($request->validated()), 201);
    }

    public function update(ActualizarProductoRequest $request, int $id): JsonResponse
    {
        return response()->json($this->productos->actualizar($id, $request->validated()));
    }

    public function precios(int $id): JsonResponse
    {
        return response()->json($this->productos->historialDePrecios($id));
    }

    // ---------- Lotes ----------

    public function buscarLotes(Request $request): JsonResponse
    {
        return response()->json($this->lotes->buscar($request->validate(['q' => 'nullable|string|max:50'])['q'] ?? null));
    }

    public function lotesVendibles(Request $request): JsonResponse
    {
        return response()->json($this->lotes->vendibles($request->validate(['q' => 'nullable|string|max:50'])['q'] ?? null));
    }

    public function kardex(string $codigoLote): JsonResponse
    {
        return response()->json($this->lotes->kardex($codigoLote));
    }

    public function cambiarVencimiento(CambiarVencimientoRequest $request, int $id): JsonResponse
    {
        return response()->json($this->lotes->cambiarVencimiento($id, $request->validated('fecha_vencimiento')));
    }
}
