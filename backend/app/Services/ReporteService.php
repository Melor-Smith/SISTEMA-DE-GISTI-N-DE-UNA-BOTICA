<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Repositories\CierreRepository;
use App\Repositories\ReporteRepository;
use App\Support\BaseDatos\ContextoBaseDatos;
use Illuminate\Support\Facades\Auth;

/** Reportes y cierre de mes: solo administrador. */
class ReporteService
{
    public function __construct(
        private readonly ContextoBaseDatos $bd,
        private readonly ReporteRepository $reportes,
        private readonly CierreRepository $cierres,
    ) {}

    public function mensual(?int $anio): array
    {
        return $this->bd->ejecutar(fn () => $this->reportes->mensual($anio));
    }

    public function anual(): array
    {
        return $this->bd->ejecutar(fn () => $this->reportes->anual());
    }

    public function porProducto(?string $desde, ?string $hasta): array
    {
        return $this->bd->ejecutar(fn () => $this->reportes->porProducto($desde, $hasta));
    }

    public function porPromocion(): array
    {
        return $this->bd->ejecutar(fn () => $this->reportes->porPromocion());
    }

    public function ventas(?string $desde, ?string $hasta): array
    {
        return $this->bd->ejecutar(fn () => $this->reportes->ventas($desde, $hasta));
    }

    public function valorizacion(): array
    {
        return $this->bd->ejecutar(function () {
            $productos = $this->reportes->valorizacion();

            return [
                'productos' => $productos,
                'totales' => [
                    'valor_costo' => round(array_sum(array_column($productos, 'valor_costo')), 2),
                    'valor_venta' => round(array_sum(array_column($productos, 'valor_venta')), 2),
                    'ganancia_potencial' => round(array_sum(array_column($productos, 'ganancia_potencial')), 2),
                ],
                'alertas' => array_values(array_filter($productos,
                    fn ($p) => in_array($p['revision_precio'], ['MARGEN BAJO', 'PRECIO BAJO EL COSTO'], true))),
            ];
        });
    }

    public function proveedores(): array
    {
        return $this->bd->ejecutar(fn () => $this->reportes->proveedores());
    }

    public function historialDePrecios(): array
    {
        return $this->bd->ejecutar(fn () => $this->reportes->historialDePrecios());
    }

    public function historialDeVencimientos(): array
    {
        return $this->bd->ejecutar(fn () => $this->reportes->historialDeVencimientos());
    }

    public function cierres(): array
    {
        return $this->bd->ejecutar(fn () => $this->cierres->listar());
    }

    public function vistaPreviaCierre(int $anio, int $mes): array
    {
        return $this->bd->ejecutar(fn () => $this->cierres->vistaPrevia($anio, $mes)
            ?? ['anio' => $anio, 'mes' => $mes, 'estado' => 'SIN VENTAS', 'comprobantes' => 0, 'ingresos' => 0, 'ganancia' => 0]);
    }

    /** No se puede deshacer: sp_cerrar_mes valida que el mes terminó y que no esté cerrado. */
    public function cerrarMes(int $anio, int $mes): array
    {
        $idEmpleado = (int) Auth::user()->id_empleado;

        return $this->bd->ejecutar(function () use ($anio, $mes, $idEmpleado) {
            $this->cierres->cerrar($anio, $mes, $idEmpleado);

            return $this->cierres->cierre($anio, $mes) ?? throw new ApiException(500, 'No se pudo leer el cierre.');
        });
    }
}
