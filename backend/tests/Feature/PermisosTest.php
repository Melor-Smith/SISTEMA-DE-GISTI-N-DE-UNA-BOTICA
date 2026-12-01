<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Support\BaseDatos\ContextoBaseDatos;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PermisosTest extends TestCase
{
    public function test_el_tecnico_no_ve_reportes_ni_el_historial_de_movimientos_ni_usuarios(): void
    {
        $this->iniciarSesion('ltorres');
        foreach (['/api/reportes/mensual', '/api/reportes/valorizacion', '/api/usuarios', '/api/movimientos', '/api/cierres', '/api/promociones'] as $ruta) {
            $this->getJson($ruta)->assertForbidden();
        }
        $this->postJson('/api/ventas/1/anular', ['motivo' => 'x'])->assertForbidden();
    }

    public function test_el_tecnico_no_recibe_costos_y_el_administrador_si(): void
    {
        $this->iniciarSesion('ltorres');
        $producto = $this->getJson('/api/productos/1')->assertOk()->json();
        $this->assertArrayNotHasKey('costo_promedio', $producto);

        $inicio = $this->getJson('/api/inicio')->assertOk()->json();
        $this->assertArrayNotHasKey('ganancia_anio', $inicio);

        $this->cambiarA('administradora');
        $this->assertArrayHasKey('costo_promedio', $this->getJson('/api/productos/1')->json());
        $this->getJson('/api/inicio')->assertOk()->assertJsonPath('ganancia_anio.anio', 2026);
    }

    /** Aunque la aplicación tuviera un error, PostgreSQL rechaza lo que el rol no puede hacer. */
    public function test_postgresql_rechaza_al_vendedor_aunque_se_salte_la_aplicacion(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/permiso denegado|permission denied/');

        app(ContextoBaseDatos::class)->ejecutarComo(Rol::Recepcionista, 2,
            fn () => DB::select('SELECT * FROM v_ganancia_mensual'));
    }

    public function test_el_administrador_no_puede_editar_el_costo_promedio(): void
    {
        $this->iniciarSesion('administradora');
        $this->putJson('/api/productos/1', ['costo_promedio' => 1])->assertUnprocessable();
    }
}
