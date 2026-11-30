<?php

namespace App\Support;

/**
 * PDO devuelve los NUMERIC de PostgreSQL como texto ("12.50").
 * Para el JSON se convierten a número; los códigos, RUC, DNI y fechas siguen como texto.
 */
final class Datos
{
    public static function fila(?object $fila): ?array
    {
        if ($fila === null) {
            return null;
        }
        $salida = [];
        foreach ((array) $fila as $clave => $valor) {
            $salida[$clave] = is_string($valor) && preg_match('/^-?\d+\.\d+$/', $valor) ? (float) $valor : $valor;
        }

        return $salida;
    }

    /** @param iterable<object> $filas */
    public static function filas(iterable $filas): array
    {
        $salida = [];
        foreach ($filas as $f) {
            $salida[] = self::fila($f);
        }

        return $salida;
    }
}
