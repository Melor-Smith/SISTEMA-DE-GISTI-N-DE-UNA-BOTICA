<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Repositories\VentaRepository;
use App\Support\BaseDatos\ContextoBaseDatos;
use App\Support\BaseDatos\TraductorErroresBD;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;

class VentaService
{
    public function __construct(
        private readonly ContextoBaseDatos $bd,
        private readonly VentaRepository $ventas,
        private readonly TraductorErroresBD $traductor,
    ) {}

    public function listar(?string $desde, ?string $hasta, ?string $estado): array
    {
        return $this->bd->ejecutar(fn () => $this->ventas->listar($desde, $hasta, $estado));
    }

    public function detalle(int $id): array
    {
        return $this->bd->ejecutar(fn () => $this->leer($id));
    }

    public function siguienteNumero(string $tipo): string
    {
        $serie = $tipo === 'FACTURA' ? 'F001' : 'B001';

        return $this->bd->ejecutar(fn () => $this->ventas->siguienteNumero($serie));
    }

    /**
     * Registra la venta y todas sus líneas en UNA transacción: si una línea falla
     * (stock, lote vencido, precio manual fuera de rango...), no se guarda nada.
     * Cada línea va con precio_unitario NULL salvo descuento manual: el disparador
     * pone el precio de lista o la promoción vigente, congela el costo y descuenta el stock.
     */
    public function registrar(array $datos): array
    {
        $idEmpleado = (int) Auth::user()->id_empleado;

        return $this->bd->ejecutar(function () use ($datos, $idEmpleado) {
            $idVenta = $this->ventas->crearCabecera(
                $idEmpleado,
                $datos['tipo_comprobante'],
                $datos['numero_comprobante'],
                $datos['documento_cliente'] ?? null,
            );

            foreach (array_values($datos['lineas']) as $i => $linea) {
                try {
                    $this->ventas->agregarLinea(
                        $idVenta,
                        (int) $linea['id_lote'],
                        (int) $linea['cantidad'],
                        isset($linea['precio_unitario']) ? (float) $linea['precio_unitario'] : null,
                    );
                } catch (QueryException $e) {
                    // Se indica qué línea falló; la transacción se deshace completa.
                    [$estado, $cuerpo] = $this->traductor->traducir($e);
                    throw new ApiException($estado, $cuerpo['mensaje'], [...$cuerpo, 'linea' => $i + 1]);
                }
            }

            return $this->leer($idVenta);
        });
    }

    /** Solo administrador. La base exige mes abierto y motivo, y devuelve las unidades. */
    public function anular(int $id, string $motivo): array
    {
        $idEmpleado = (int) Auth::user()->id_empleado;

        return $this->bd->ejecutar(function () use ($id, $motivo, $idEmpleado) {
            if (! $this->ventas->anular($id, $idEmpleado, $motivo)) {
                throw ApiException::noEncontrado('la venta');
            }

            return $this->leer($id);
        });
    }

    private function leer(int $id): array
    {
        $venta = $this->ventas->cabecera($id) ?? throw ApiException::noEncontrado('la venta');
        $venta['lineas'] = $this->ventas->lineas($id);
        $venta['total'] = round(array_sum(array_column($venta['lineas'], 'subtotal')), 2);
        $venta['descuento_total'] = round(array_sum(array_column($venta['lineas'], 'descuento')), 2);

        return $venta;
    }
}
