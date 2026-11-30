<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActualizarUsuarioRequest;
use App\Http\Requests\CambiarClaveRequest;
use App\Http\Requests\CrearUsuarioRequest;
use App\Services\UsuarioService;
use Illuminate\Http\JsonResponse;

class UsuarioController extends Controller
{
    public function __construct(private readonly UsuarioService $usuarios) {}

    public function index(): JsonResponse
    {
        return response()->json($this->usuarios->listar());
    }

    public function store(CrearUsuarioRequest $request): JsonResponse
    {
        return response()->json($this->usuarios->crear($request->validated()), 201);
    }

    public function update(ActualizarUsuarioRequest $request, int $id): JsonResponse
    {
        return response()->json($this->usuarios->actualizar($id, $request->validated()));
    }

    public function cambiarClave(CambiarClaveRequest $request, int $id): JsonResponse
    {
        $this->usuarios->cambiarClave($id, $request->validated('clave'));

        return response()->json(['mensaje' => 'Contraseña actualizada.']);
    }
}
