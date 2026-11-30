<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Repositories\PromocionRepository;
use App\Support\BaseDatos\ContextoBaseDatos;
use Illuminate\Support\Facades\Auth;

class PromocionService
{
    public function __construct(
        private readonly ContextoBaseDatos $bd,
        private readonly PromocionRepository $promociones,
    ) {}

    public function vigentes(): array
    {
        return $this->bd->ejecutar(fn () => $this->promociones->vigentes());
    }

    public function listar(): array
    {
        return $this->bd->ejecutar(fn () => $this->promociones->listar());
    }

    /** Crea la promoción y su alcance (categorías y/o productos) en una sola transacción. */
    public function crear(array $datos): array
    {
        $idEmpleado = (int) Auth::user()->id_empleado;

        return $this->bd->ejecutar(function () use ($datos, $idEmpleado) {
            $id = $this->promociones->crear($datos['nombre'], $datos['tipo_descuento'], (float) $datos['valor'],
                $datos['fecha_inicio'], $datos['fecha_fin'], $idEmpleado);
            foreach (array_unique($datos['categorias'] ?? []) as $idCategoria) {
                $this->promociones->agregarAlcance($id, (int) $idCategoria, null);
            }
            foreach (array_unique($datos['productos'] ?? []) as $idProducto) {
                $this->promociones->agregarAlcance($id, null, (int) $idProducto);
            }

            return $this->promociones->listar($id)[0];
        });
    }

    public function actualizar(int $id, array $datos): array
    {
        return $this->bd->ejecutar(function () use ($id, $datos) {
            if (! $this->promociones->actualizar($id, $datos)) {
                throw ApiException::noEncontrado('la promoción');
            }

            return $this->promociones->listar($id)[0];
        });
    }

    public function cancelar(int $id): array
    {
        return $this->bd->ejecutar(function () use ($id) {
            if (! $this->promociones->cancelar($id)) {
                throw new ApiException(422, 'La promoción no existe o ya estaba cancelada.');
            }

            return $this->promociones->listar($id)[0];
        });
    }
}
