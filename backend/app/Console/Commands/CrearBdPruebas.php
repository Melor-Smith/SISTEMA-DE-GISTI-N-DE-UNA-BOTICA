<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Crea (o recrea) una base de pruebas con los scripts de la carpeta db/
 * y las contraseñas de prueba. Las pruebas automáticas (php artisan test)
 * registran ventas y recepciones de verdad: por eso corren en esta copia y
 * nunca en la base real.
 *
 * Usa el superusuario de PostgreSQL (conexión pgsql_admin) y, por seguridad,
 * solo acepta nombres que terminen en "_test".
 */
class CrearBdPruebas extends Command
{
    protected $signature = 'botica:crear-bd-pruebas {--nombre=botica_brisas_test}';

    protected $description = 'Crea la base de pruebas desde db/01..04, db/06 y db/07';

    private const SCRIPTS = ['01_tablas.sql', '02_datos.sql', '03_vistas.sql', '04_roles.sql', '06_mejoras.sql', '07_tecnico.sql', '08_administradora.sql'];

    public function handle(): int
    {
        $nombre = (string) $this->option('nombre');
        if (! preg_match('/^[a-z][a-z0-9_]*_test$/', $nombre)) {
            $this->error('Por seguridad, el nombre debe terminar en "_test" (por ejemplo, botica_brisas_test).');

            return self::FAILURE;
        }

        $carpeta = realpath(base_path('../db'));
        if ($carpeta === false) {
            $this->error('No se encontró la carpeta db/ junto a backend/.');

            return self::FAILURE;
        }

        $admin = DB::connection('pgsql_admin');
        $this->line("Recreando la base {$nombre}…");
        $admin->statement("DROP DATABASE IF EXISTS {$nombre} WITH (FORCE)");
        $admin->statement("CREATE DATABASE {$nombre} ENCODING 'UTF8'");
        $admin->statement("ALTER DATABASE {$nombre} SET timezone TO 'America/Lima'");

        config(['database.connections.pgsql_admin_destino' => [...config('database.connections.pgsql_admin'), 'database' => $nombre]]);
        $destino = DB::connection('pgsql_admin_destino');
        foreach (self::SCRIPTS as $script) {
            $this->line("  ejecutando {$script}");
            $destino->unprepared(file_get_contents($carpeta.DIRECTORY_SEPARATOR.$script));
        }

        foreach (AsignarClavesPrueba::CLAVES_PRUEBA as $usuario => $clave) {
            $destino->update('UPDATE usuario SET clave_hash = ? WHERE usuario = ?', [Hash::make($clave), $usuario]);
        }
        DB::purge('pgsql_admin_destino');

        $this->info("Base {$nombre} lista, con las contraseñas de prueba.");

        return self::SUCCESS;
    }
}
