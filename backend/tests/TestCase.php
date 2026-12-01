<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;

/**
 * Las pruebas corren contra botica_brisas_test (ver phpunit.xml). Esa base se
 * recrea con "composer test" o "php artisan botica:crear-bd-pruebas".
 * Registran ventas y recepciones de verdad, por eso nunca usan la base real.
 */
abstract class TestCase extends BaseTestCase
{
    protected const CLAVES = ['administradora' => 'Admin#2026', 'ltorres' => 'Torres#2026', 'mrios' => 'Rios#2026'];

    protected function setUp(): void
    {
        parent::setUp();
        // Sanctum trata como SPA (con sesión) solo lo que viene del frontend.
        $this->withHeaders(['Referer' => 'http://localhost:5173', 'Accept' => 'application/json']);
    }

    protected function iniciarSesion(string $usuario): TestResponse
    {
        return $this->postJson('/api/auth/login', ['usuario' => $usuario, 'clave' => self::CLAVES[$usuario]])
            ->assertOk();
    }

    /**
     * En una prueba la aplicación no se reinicia entre peticiones, y el guard
     * de Sanctum recuerda al primer usuario. Se descartan los guards para que
     * la siguiente petición vea la cuenta nueva (en producción cada petición
     * empieza limpia).
     */
    protected function cambiarA(string $usuario): void
    {
        $this->postJson('/api/auth/logout');
        $this->app['auth']->forgetGuards();
        $this->iniciarSesion($usuario);
    }

    protected function cerrarSesion(): void
    {
        $this->postJson('/api/auth/logout');
        $this->app['auth']->forgetGuards();
    }

    protected function numeroUnico(string $serie): string
    {
        return $serie.'-'.random_int(1000000, 9999999);
    }
}
