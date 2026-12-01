<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CatalogoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Categorías, laboratorios, ubicaciones, proveedores y empleados.
 * La entidad llega en la ruta y se valida contra esta lista.
 */
class CatalogoController extends Controller
{
    private const REGLAS = [
        'categorias' => ['nombre_categoria' => 'string|max:60'],
        'laboratorios' => ['nombre_laboratorio' => 'string|max:60'],
        'ubicaciones' => ['zona' => 'string|max:40', 'estante' => 'string|max:20'],
        'proveedores' => ['ruc' => 'string|size:11', 'razon_social' => 'string|max:100'],
        'empleados' => ['dni' => 'string|size:8', 'nombre_empleado' => 'string|max:100', 'cargo' => 'string|max:40'],
    ];

    public function __construct(private readonly CatalogoService $catalogo) {}

    public function todo(): JsonResponse
    {
        return response()->json($this->catalogo->todo());
    }

    public function index(string $entidad): JsonResponse
    {
        return response()->json($this->catalogo->listar($entidad));
    }

    public function store(Request $request, string $entidad): JsonResponse
    {
        $datos = $request->validate(array_map(fn ($r) => 'required|'.$r, self::REGLAS[$entidad]));

        return response()->json($this->catalogo->crear($entidad, $datos), 201);
    }

    /** Alta de proveedor desde la pantalla de recepción (administrador y técnico). */
    public function crearProveedor(Request $request): JsonResponse
    {
        return $this->store($request, 'proveedores');
    }

    public function update(Request $request, string $entidad, int $id): JsonResponse
    {
        $datos = $request->validate(array_map(fn ($r) => 'sometimes|'.$r, self::REGLAS[$entidad]));

        return response()->json($this->catalogo->actualizar($entidad, $id, $datos));
    }
}
