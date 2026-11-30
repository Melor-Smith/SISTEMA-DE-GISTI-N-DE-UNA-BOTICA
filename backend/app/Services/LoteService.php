<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Repositories\LoteRepository;
use App\Support\BaseDatos\ContextoBaseDatos;

class LoteService
{
    public function __construct(
        private readonly ContextoBaseDatos $bd,
        private readonly LoteRepository $lotes,
    ) {}

    public function buscar(?string $texto): array
    {
        return $this->bd->ejecutar(fn () => $this->lotes->buscar($texto));
    }

    public function vendibles(?string $texto): array
    {
        return $this->bd->ejecutar(fn () => $this->lotes->vendibles($texto));
    }

    public function kardex(string $codigoLote): array
    {
        return $this->bd->ejecutar(function () use ($codigoLote) {
            $movimientos = $this->lotes->kardex($codigoLote);
            if ($movimientos === []) {
                throw ApiException::noEncontrado("el lote {$codigoLote} o no tiene movimientos");
            }

            return [
                'codigo_lote' => $codigoLote,
                'saldo_actual' => end($movimientos)['saldo'],
                'movimientos' => $movimientos,
            ];
        });
    }

    public function cambiarVencimiento(int $id, string $fecha): array
    {
        return $this->bd->ejecutar(function () use ($id, $fecha) {
            if (! $this->lotes->cambiarVencimiento($id, $fecha)) {
                throw ApiException::noEncontrado('el lote');
            }
            $lote = $this->lotes->porId($id);
            $lote['historial_vencimiento'] = $this->lotes->historialDeVencimiento($id);

            return $lote;
        });
    }
}
