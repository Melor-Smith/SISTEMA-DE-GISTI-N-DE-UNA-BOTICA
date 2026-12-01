<?php

namespace Tests\Feature;

use Tests\TestCase;

class AutenticacionTest extends TestCase
{
    public function test_el_tecnico_inicia_sesion_y_recibe_su_rol_y_su_menu(): void
    {
        $this->iniciarSesion('ltorres')
            ->assertJson([
                'usuario' => 'ltorres',
                'rol' => 'RECEPCIONISTA',
                'rol_etiqueta' => 'Técnico',
                'nombre' => 'Luis Alberto Torres Vela',
            ])
            ->assertJsonMissing(['clave_hash'])
            ->assertJsonPath('pantallas', ['inicio', 'productos', 'recepcion', 'ventas', 'kardex']);

        $this->getJson('/api/auth/sesion')->assertOk()->assertJsonPath('rol', 'RECEPCIONISTA');
    }

    public function test_el_administrador_recibe_todas_las_pantallas(): void
    {
        $this->iniciarSesion('administradora')
            ->assertJsonPath('rol_etiqueta', 'Administrador')
            ->assertJsonFragment(['reportes'])
            ->assertJsonFragment(['usuarios']);
    }

    public function test_clave_incorrecta_da_un_mensaje_generico(): void
    {
        $this->postJson('/api/auth/login', ['usuario' => 'ltorres', 'clave' => 'equivocada'])
            ->assertUnauthorized()
            ->assertJson(['mensaje' => 'Usuario o contraseña incorrectos.']);

        $this->postJson('/api/auth/login', ['usuario' => 'no_existe', 'clave' => 'loquesea123'])
            ->assertUnauthorized()
            ->assertJson(['mensaje' => 'Usuario o contraseña incorrectos.']);
    }

    public function test_sin_sesion_no_se_accede_a_los_datos(): void
    {
        $this->getJson('/api/inicio')->assertUnauthorized()->assertJson(['mensaje' => 'Inicie sesión para continuar.']);
    }

    public function test_cerrar_sesion(): void
    {
        $this->iniciarSesion('mrios');
        $this->postJson('/api/auth/logout')->assertOk()->assertJson(['mensaje' => 'Sesión cerrada.']);
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/auth/sesion')->assertUnauthorized();
    }

    public function test_la_salud_muestra_la_zona_horaria_de_lima(): void
    {
        $this->getJson('/api/salud')->assertOk()->assertJson(['estado' => 'ok', 'zona_horaria' => 'America/Lima']);
    }
}
