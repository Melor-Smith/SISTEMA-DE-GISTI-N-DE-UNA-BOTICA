<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    public function login(LoginRequest $request): JsonResponse
    {
        return response()->json($this->auth->iniciarSesion($request->input('usuario'), $request->input('clave'), $request));
    }

    public function logout(Request $request): JsonResponse
    {
        $this->auth->cerrarSesion($request);

        return response()->json(['mensaje' => 'Sesión cerrada.']);
    }

    public function sesion(): JsonResponse
    {
        return response()->json($this->auth->perfil());
    }
}
