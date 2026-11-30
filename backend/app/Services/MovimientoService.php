<?php

namespace App\Services;

use App\Repositories\LoteRepository;
use App\Repositories\MovimientoRepository;
use App\Support\BaseDatos\ContextoBaseDatos;
use Illuminate\Support\Facades\Auth;

/** Bajas, devoluciones y ajustes: solo administrador. */
class MovimientoService
{
    public function __construct(
        private readonly ContextoBaseDatos $bd,
        private readonly MovimientoRepository $movimientos,
        private readonly LoteRepository $lotes,
    ) {}

    public function listar(?int $idLote): array
    {
        return $this->bd->ejecutar(fn () => $this->movimientos->listar($idLote));
    }

    /** El disparador valida el stock (RN-08) y lo devuelto frente a lo recibido (RN-16). */
    public function registrar(array $datos): array
    {
        $idEmpleado = (int) Auth::user()->id_empleado;

        return $this->bd->ejecutar(function () use ($datos, $idEmpleado) {
            $id = $this->movimientos->crear(
                (int) $datos['id_lote'],
                $idEmpleado,
                isset($datos['id_recepcion']) ? (int) $datos['id_recepcion'] : null,
                $datos['tipo_movimiento'],
                (int) $datos['cantidad'],
                $datos['motivo'],
            );

            return ['id_movimiento' => $id, 'lote' => $this->lotes->porId((int) $datos['id_lote'])];
        });
    }
}
