<?php

namespace App\Repositories;

use App\Support\Datos;
use Illuminate\Support\Facades\DB;

/** Solo administrador. */
class CierreRepository
{
    public function listar(): array
    {
        return Datos::filas(DB::select(
            'SELECT c.anio, c.mes, c.comprobantes, c.ingresos, c.descuentos, c.costo_ventas, c.ganancia,
                    c.fecha_cierre, e.nombre_empleado AS cerrado_por
               FROM cierre_mensual c JOIN empleado e ON e.id_empleado = c.id_empleado
              ORDER BY c.anio DESC, c.mes DESC'
        ));
    }

    /** Lo que quedaría guardado al cerrar el mes (sale de la vista mensual). */
    public function vistaPrevia(int $anio, int $mes): ?array
    {
        return Datos::fila(DB::selectOne('SELECT * FROM v_ganancia_mensual WHERE anio = ? AND mes = ?', [$anio, $mes]));
    }

    /** sp_cerrar_mes valida que el mes haya terminado y que no esté cerrado. */
    public function cerrar(int $anio, int $mes, int $idEmpleado): void
    {
        DB::statement('CALL sp_cerrar_mes(?, ?, ?)', [$anio, $mes, $idEmpleado]);
    }

    public function cierre(int $anio, int $mes): ?array
    {
        return Datos::fila(DB::selectOne('SELECT * FROM cierre_mensual WHERE anio = ? AND mes = ?', [$anio, $mes]));
    }
}
