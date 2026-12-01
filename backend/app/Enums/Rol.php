<?php

namespace App\Enums;

/**
 * Roles de la aplicación. El valor es el que guarda la columna usuario.rol;
 * cada uno corresponde a un rol de PostgreSQL (db/04_roles.sql y db/07_tecnico.sql).
 *
 *  Administrador (DUENO): ve todas las ventas y los reportes, crea usuarios.
 *  Técnico (RECEPCIONISTA): registra ventas (entregas) y compras (recepciones),
 *  bajas, ajustes y proveedores; solo ve sus ventas del día.
 */
enum Rol: string
{
    case Dueno = 'DUENO';
    case Recepcionista = 'RECEPCIONISTA';

    /** Rol de PostgreSQL que se toma con SET LOCAL ROLE en cada transacción. */
    public function rolBaseDatos(): string
    {
        return match ($this) {
            self::Dueno => 'rol_dueno',
            self::Recepcionista => 'rol_recepcionista',
        };
    }

    /** Nombre que ve el usuario en la interfaz. */
    public function etiqueta(): string
    {
        return match ($this) {
            self::Dueno => 'Administrador',
            self::Recepcionista => 'Técnico',
        };
    }

    /** Pantallas que puede abrir cada rol (para armar el menú del frontend). */
    public function pantallas(): array
    {
        $comunes = ['inicio', 'productos', 'recepcion', 'ventas', 'kardex'];

        return match ($this) {
            self::Recepcionista => $comunes,
            self::Dueno => [...$comunes, 'movimientos', 'proveedores', 'promociones', 'reportes',
                'cierres', 'historial-precios', 'usuarios', 'catalogo'],
        };
    }
}
