<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Error de la aplicación con su código HTTP y un mensaje para el usuario.
 */
class ApiException extends RuntimeException
{
    public function __construct(
        private readonly int $estado,
        string $mensaje,
        private readonly array $extra = [],
    ) {
        parent::__construct($mensaje);
    }

    public function render(): JsonResponse
    {
        return response()->json(['mensaje' => $this->getMessage(), ...$this->extra], $this->estado);
    }

    public static function noEncontrado(string $que): self
    {
        return new self(404, "No se encontró {$que}.");
    }
}
