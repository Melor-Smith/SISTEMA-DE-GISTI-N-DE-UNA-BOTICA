<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Repositories\CatalogoRepository;
use App\Support\BaseDatos\ContextoBaseDatos;

class CatalogoService
{
    public function __construct(
        private readonly ContextoBaseDatos $bd,
        private readonly CatalogoRepository $catalogo,
    ) {}

    /** Todo lo que necesitan los formularios (selects). */
    public function todo(): array
    {
        return $this->bd->ejecutar(fn () => array_combine(
            array_keys(CatalogoRepository::ENTIDADES),
            array_map(fn ($e) => $this->catalogo->listar($e), array_keys(CatalogoRepository::ENTIDADES))
        ));
    }

    public function listar(string $entidad): array
    {
        return $this->bd->ejecutar(fn () => $this->catalogo->listar($entidad));
    }

    public function crear(string $entidad, array $datos): array
    {
        return $this->bd->ejecutar(fn () => $this->catalogo->crear($entidad, $datos));
    }

    public function actualizar(string $entidad, int $id, array $datos): array
    {
        return $this->bd->ejecutar(fn () => $this->catalogo->actualizar($entidad, $id, $datos))
            ?? throw ApiException::noEncontrado('el registro');
    }
}
