<?php

namespace App\Console\Commands;

use App\Enums\Rol;
use App\Repositories\UsuarioRepository;
use App\Support\BaseDatos\ContextoBaseDatos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Los hashes de 02_datos.sql son de ejemplo y no sirven para iniciar sesión.
 * Este comando les pone contraseñas reales (bcrypt) a las cuentas de prueba.
 * Usa la conexión de la aplicación (app_web) con el rol de administrador.
 */
class AsignarClavesPrueba extends Command
{
    protected $signature = 'botica:claves
        {--usuario=* : Pares usuario=clave; sin opciones usa las claves de prueba del README}';

    protected $description = 'Asigna contraseñas bcrypt reales a las cuentas de prueba (administradora, ltorres, mrios)';

    public const CLAVES_PRUEBA = [
        'administradora' => 'Admin#2026',
        'ltorres' => 'Torres#2026',
        'mrios' => 'Rios#2026',
    ];

    public function handle(ContextoBaseDatos $bd, UsuarioRepository $usuarios): int
    {
        $claves = self::CLAVES_PRUEBA;
        foreach ($this->option('usuario') as $par) {
            [$u, $c] = array_pad(explode('=', $par, 2), 2, null);
            if (! $u || ! $c || strlen($c) < 8) {
                $this->error("Formato inválido «{$par}»: use usuario=clave (clave de 8 caracteres o más).");

                return self::FAILURE;
            }
            $claves = [$u => $c];
        }

        $idDuena = (int) (DB::selectOne("SELECT id_empleado FROM usuario WHERE rol = 'DUENO' ORDER BY id_usuario LIMIT 1")->id_empleado ?? 0);

        $bd->ejecutarComo(Rol::Dueno, $idDuena, function () use ($claves, $usuarios) {
            foreach ($claves as $usuario => $clave) {
                $ok = $usuarios->cambiarClavePorNombre($usuario, Hash::make($clave));
                $this->line(($ok ? '  ✓ ' : '  ✗ no existe ').$usuario);
            }
        });

        $this->info('Contraseñas actualizadas en '.config('database.connections.pgsql.database').'.');

        return self::SUCCESS;
    }
}
