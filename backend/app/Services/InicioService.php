<?php

namespace App\Services;

use App\Enums\Rol;
use App\Repositories\InicioRepository;
use App\Support\BaseDatos\ContextoBaseDatos;
use Illuminate\Support\Facades\Auth;

class InicioService
{
    public function __construct(
        private readonly ContextoBaseDatos $bd,
        private readonly InicioRepository $inicio,
    ) {}

    /**
     * Vendedor: alertas de stock, lotes por vencer y promociones vigentes.
     * Administrador: además, valor del inventario y ganancias del año.
     */
    public function resumen(): array
    {
        $esAdministrador = Auth::user()->rolEnum() === Rol::Dueno;

        return $this->bd->ejecutar(function () use ($esAdministrador) {
            $datos = [
                'alertas_stock' => $this->inicio->alertasDeStock(),
                'lotes_por_vencer' => $this->inicio->lotesPorVencer(),
                'promociones_vigentes' => $this->inicio->promocionesVigentes(),
            ];
            if ($esAdministrador) {
                $anio = (int) now()->year;
                $datos['inventario'] = $this->inicio->resumenInventario();
                $datos['ganancia_anio'] = $this->inicio->gananciaDelAnio($anio);
                $datos['ganancia_por_mes'] = $this->inicio->gananciaPorMes($anio);
            }

            return $datos;
        });
    }
}
