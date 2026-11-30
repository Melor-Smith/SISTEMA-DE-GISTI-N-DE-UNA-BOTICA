<?php

namespace App\Services;

use App\Enums\Rol;
use App\Exceptions\ApiException;
use App\Repositories\ProductoRepository;
use App\Support\BaseDatos\ContextoBaseDatos;
use Illuminate\Support\Facades\Auth;

class ProductoService
{
    public function __construct(
        private readonly ContextoBaseDatos $bd,
        private readonly ProductoRepository $productos,
    ) {}

    private function verCostos(): bool
    {
        return Auth::user()->rolEnum() === Rol::Dueno;
    }

    public function listar(?string $texto, ?int $idCategoria, ?int $idUbicacion): array
    {
        $verCostos = $this->verCostos();

        return $this->bd->ejecutar(fn () => $this->productos->listar($texto, $idCategoria, $idUbicacion, $verCostos));
    }

    /** Producto con sus lotes (con vencimiento y si ya venció). */
    public function detalle(int $id): array
    {
        $verCostos = $this->verCostos();

        return $this->bd->ejecutar(function () use ($id, $verCostos) {
            $producto = $this->productos->porId($id, $verCostos) ?? throw ApiException::noEncontrado('el producto');
            $producto['lotes'] = $this->productos->lotes($id);

            return $producto;
        });
    }

    /** El costo promedio nace en 0: lo fija la primera recepción. */
    public function crear(array $datos): array
    {
        return $this->bd->ejecutar(function () use ($datos) {
            $id = $this->productos->crear($datos);

            return $this->productos->porId($id, true);
        });
    }

    /** Un cambio de precio_venta queda en historial_precio como MANUAL, con el empleado. */
    public function actualizar(int $id, array $datos): array
    {
        return $this->bd->ejecutar(function () use ($id, $datos) {
            if (! $this->productos->actualizar($id, $datos)) {
                throw ApiException::noEncontrado('el producto');
            }

            return $this->productos->porId($id, true);
        });
    }

    public function historialDePrecios(int $id): array
    {
        return $this->bd->ejecutar(fn () => $this->productos->historialDePrecios($id));
    }
}
