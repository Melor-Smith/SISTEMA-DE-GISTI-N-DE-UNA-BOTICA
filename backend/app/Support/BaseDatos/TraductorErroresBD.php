<?php

namespace App\Support\BaseDatos;

use Illuminate\Database\QueryException;

/**
 * Convierte los errores de PostgreSQL en respuestas para el usuario.
 *
 * Las reglas de negocio viven en la base de datos (disparadores, CHECK,
 * UNIQUE y permisos). Cuando PostgreSQL rechaza algo:
 *  - Un RAISE EXCEPTION de un disparador ya trae un mensaje claro
 *    (por ejemplo, "RN-08: el lote 2 tiene 5 unidades..."): se muestra tal cual.
 *  - Una restricción CHECK o UNIQUE trae un mensaje técnico con el nombre de la
 *    restricción: se traduce con el diccionario de abajo y se adjunta el original.
 */
final class TraductorErroresBD
{
    /** Mensajes por nombre de restricción (ver db/01_tablas.sql y db/06_mejoras.sql). */
    private const MENSAJES = [
        // UNIQUE
        'uq_recepcion_documento' => 'Esa factura de ese proveedor ya fue registrada (RN-15).',
        'uq_venta_comprobante' => 'Ese número de comprobante ya existe (RN-18).',
        'uq_detalle_recepcion_lote' => 'Un lote aparece una sola vez en cada recepción: sume las cantidades en una sola línea.',
        'uq_detalle_venta_lote' => 'Un lote aparece una sola vez en cada venta: sume las cantidades en una sola línea.',
        'uq_lote_producto' => 'Ese número de lote ya existe para el producto (RN-12).',
        'uq_ubicacion' => 'Ya existe esa zona y estante.',
        'uq_alcance_categoria' => 'La categoría ya está en el alcance de la promoción.',
        'uq_alcance_producto' => 'El producto ya está en el alcance de la promoción.',
        'pk_cierre_mensual' => 'Ese mes ya está cerrado.',
        'producto_codigo_producto_key' => 'Ya existe un producto con ese código (RN-11).',
        'producto_registro_sanitario_key' => 'Ya existe un producto con ese registro sanitario.',
        'proveedor_ruc_key' => 'Ya existe un proveedor con ese RUC.',
        'empleado_dni_key' => 'Ya existe un empleado con ese DNI.',
        'usuario_usuario_key' => 'Ese nombre de usuario ya está en uso.',
        'usuario_id_empleado_key' => 'Ese empleado ya tiene una cuenta de usuario.',
        'categoria_nombre_categoria_key' => 'Ya existe una categoría con ese nombre.',
        'laboratorio_nombre_laboratorio_key' => 'Ya existe un laboratorio con ese nombre.',
        // CHECK
        'ck_proveedor_ruc' => 'El RUC debe tener 11 dígitos y empezar por 10, 15, 17 o 20.',
        'ck_empleado_dni' => 'El DNI debe tener 8 dígitos.',
        'ck_usuario_rol' => 'El rol debe ser DUENO (administrador) o RECEPCIONISTA (vendedor).',
        'ck_producto_unidades' => 'Las unidades por empaque deben ser mayores que cero.',
        'ck_producto_rs' => 'El registro sanitario debe tener prefijo y número, por ejemplo EN-01245.',
        'ck_producto_precio' => 'El precio de venta debe ser mayor que cero.',
        'ck_producto_minimo' => 'El stock mínimo debe ser cero o más.',
        'ck_producto_margen' => 'El margen objetivo debe estar entre 0 y menos de 1 (por ejemplo, 0.25 = 25 %).',
        'ck_lote_stock' => 'El stock del lote no puede quedar negativo (RN-08).',
        'ck_recepcion_documento' => 'El número de documento debe tener el formato F001-004512.',
        'ck_detalle_cantidad' => 'La cantidad recibida debe ser mayor que cero.',
        'ck_detalle_precio' => 'El costo unitario debe ser mayor que cero.',
        'ck_movimiento_tipo' => 'El tipo de movimiento debe ser BAJA, DEVOLUCION, ENTRADA o SALIDA.',
        'ck_movimiento_cantidad' => 'La cantidad debe ser mayor que cero.',
        'ck_movimiento_devolucion' => 'Solo las devoluciones llevan recepción de origen, y siempre la llevan (RN-16).',
        'ck_movimiento_motivo' => 'Indique el motivo del movimiento.',
        'fk_movimiento_detalle' => 'Ese lote no llegó en la recepción indicada (RN-16).',
        'ck_promocion_tipo' => 'El tipo de descuento debe ser PORCENTAJE o MONTO.',
        'ck_promocion_valor' => 'El descuento debe ser mayor que cero y, si es porcentaje, menor que 100 (RN-23).',
        'ck_promocion_fechas' => 'La fecha de fin no puede ser anterior a la de inicio.',
        'ck_promocion_estado' => 'El estado de la promoción debe ser ACTIVA o CANCELADA.',
        'ck_alcance_uno' => 'Cada fila del alcance apunta a una categoría o a un producto, nunca a los dos.',
        'ck_venta_tipo' => 'El comprobante debe ser BOLETA o FACTURA.',
        'ck_venta_estado' => 'El estado de la venta debe ser EMITIDA o ANULADA.',
        'ck_venta_numero' => 'El comprobante debe tener serie y número (B001-000101) y empezar con B en boletas y con F en facturas.',
        'ck_venta_cliente' => 'La factura exige el RUC del cliente (11 dígitos que empiezan por 10, 15, 17 o 20); la boleta admite un DNI de 8 dígitos o ninguno.',
        'ck_venta_anulacion' => 'Para anular una venta indique el motivo (RN-21).',
        'ck_detalle_venta_cantidad' => 'La cantidad vendida debe ser mayor que cero.',
        'ck_detalle_venta_precio' => 'El precio debe ser mayor que cero.',
        'ck_cierre_mes' => 'El mes debe estar entre 1 y 12.',
    ];

    /**
     * @return array{0:int, 1:array<string,mixed>} [estado HTTP, cuerpo JSON]
     */
    public function traducir(QueryException $e): array
    {
        $sqlstate = (string) ($e->errorInfo[0] ?? $e->getCode());
        $crudo = (string) ($e->errorInfo[2] ?? $e->getMessage());
        $mensajeBd = $this->primeraLinea($crudo);
        $nombres = $this->nombresEntreComillas($crudo);
        $restriccion = $this->restriccionConocida($nombres);

        [$estado, $mensaje] = match (true) {
            $sqlstate === 'P0001' => [422, $mensajeBd],
            $sqlstate === '23505' => [409, self::MENSAJES[$restriccion] ?? 'Ya existe un registro con esos datos.'],
            $sqlstate === '23514', $sqlstate === '23503' => [422, self::MENSAJES[$restriccion] ?? $mensajeBd],
            $sqlstate === '23502' => [422, 'Falta un dato obligatorio: '.($nombres[0] ?? 'revise el formulario').'.'],
            str_starts_with($sqlstate, '22') => [422, 'Hay un dato con formato no válido.'],
            $sqlstate === '42501' && str_contains($crudo, 'row-level security') => [403, 'La base de datos no le permite registrar o ver ese registro: el técnico solo trabaja con sus propias ventas del día.'],
            $sqlstate === '42501' => [403, 'Su rol no tiene permiso para esta operación.'],
            in_array($sqlstate, ['40001', '40P01', '55P03'], true) => [409, 'Otra operación estaba usando los mismos datos. Intente de nuevo.'],
            default => [500, 'Ocurrió un error en la base de datos.'],
        };

        $cuerpo = ['mensaje' => $mensaje, 'codigo' => $sqlstate];
        if ($estado !== 500 || config('app.debug')) {
            $cuerpo['detalle'] = $mensajeBd;
        }
        if ($restriccion !== null) {
            $cuerpo['restriccion'] = $restriccion;
        }

        return [$estado, $cuerpo];
    }

    /** "ERROR:  RN-08: el lote...\nCONTEXT: ..." -> "RN-08: el lote..." */
    private function primeraLinea(string $crudo): string
    {
        $linea = strtok($crudo, "\n") ?: $crudo;

        return trim(preg_replace('/^\s*[A-ZÁÉÍÓÚ]+:\s+/u', '', $linea));
    }

    /** Nombres entre «» o "" (PostgreSQL en español usa «»). */
    private function nombresEntreComillas(string $crudo): array
    {
        preg_match_all('/[«"]([a-z][a-z0-9_]*)[»"]/u', $crudo, $m);

        return $m[1] ?? [];
    }

    private function restriccionConocida(array $nombres): ?string
    {
        foreach (array_reverse($nombres) as $n) {
            if (isset(self::MENSAJES[$n])) {
                return $n;
            }
        }

        return null;
    }
}
