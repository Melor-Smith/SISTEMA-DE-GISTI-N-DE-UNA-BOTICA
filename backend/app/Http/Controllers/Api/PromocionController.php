<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActualizarPromocionRequest;
use App\Http\Requests\CrearPromocionRequest;
use App\Services\PromocionService;
use Illuminate\Http\JsonResponse;

class PromocionController extends Controller
{
    public function __construct(private readonly PromocionService $promociones) {}

    public function vigentes(): JsonResponse
    {
        return response()->json($this->promociones->vigentes());
    }

    public function index(): JsonResponse
    {
        return response()->json($this->promociones->listar());
    }

    public function store(CrearPromocionRequest $request): JsonResponse
    {
        return response()->json($this->promociones->crear($request->validated()), 201);
    }

    public function update(ActualizarPromocionRequest $request, int $id): JsonResponse
    {
        return response()->json($this->promociones->actualizar($id, $request->validated()));
    }

    public function cancelar(int $id): JsonResponse
    {
        return response()->json($this->promociones->cancelar($id));
    }
}
