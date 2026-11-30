<?php

namespace App\Repositories;

use App\Support\Datos;
use Illuminate\Support\Facades\DB;

class EmpleadoRepository
{
    public function datosDeSesion(int $idEmpleado): ?array
    {
        return Datos::fila(DB::selectOne(
            'SELECT id_empleado, nombre_empleado, cargo FROM empleado WHERE id_empleado = ?',
            [$idEmpleado]
        ));
    }
}
