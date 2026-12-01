<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Lotes usados: 11 (OME020-OM4522, stock 30) y 12 (SRO001-SR0098, recepción 3). */
class AdministradorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->iniciarSesion('administradora');
    }

    public function test_baja_con_motivo_descuenta_el_stock(): void
    {
        $antes = collect($this->getJson('/api/productos/8')->json('lotes'))->firstWhere('id_lote', 11)['stock_actual'];

        $this->postJson('/api/movimientos', [
            'id_lote' => 11, 'tipo_movimiento' => 'BAJA', 'cantidad' => 2, 'motivo' => 'Cajas aplastadas',
        ])->assertCreated()->assertJsonPath('lote.stock_actual', $antes - 2);
    }

    public function test_movimiento_sin_motivo_se_rechaza(): void
    {
        $this->postJson('/api/movimientos', ['id_lote' => 11, 'tipo_movimiento' => 'SALIDA', 'cantidad' => 1])
            ->assertUnprocessable()->assertJsonPath('errores.motivo.0', 'El campo motivo es obligatorio.');
    }

    public function test_devolucion_mayor_a_lo_recibido_muestra_el_mensaje_de_la_base(): void
    {
        $this->getJson('/api/recepciones/3/devolvibles')->assertOk()
            ->assertJsonFragment(['codigo_lote' => 'SRO001-SR0098', 'maximo_devolvible' => 8]);

        $this->postJson('/api/movimientos', [
            'id_lote' => 12, 'tipo_movimiento' => 'DEVOLUCION', 'id_recepcion' => 3, 'cantidad' => 9, 'motivo' => 'Prueba',
        ])->assertUnprocessable()->assertJsonPath('codigo', 'P0001');
    }

    public function test_crear_promocion_que_se_aplica_sola_y_cancelarla(): void
    {
        $promo = $this->postJson('/api/promociones', [
            'nombre' => 'Prueba vitaminas '.random_int(1, 99999),
            'tipo_descuento' => 'PORCENTAJE',
            'valor' => 10,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addDays(5)->toDateString(),
            'categorias' => [6],
        ])->assertCreated()->assertJsonPath('vigente', true)->assertJsonPath('alcance.0.tipo', 'CATEGORIA')->json();

        // La venta la registra un técnico (el administrador no atiende ventas)
        $this->cambiarA('ltorres');
        $venta = $this->postJson('/api/ventas', [
            'tipo_comprobante' => 'BOLETA',
            'numero_comprobante' => $this->numeroUnico('B002'),
            'lineas' => [['id_lote' => 13, 'cantidad' => 1]],
        ])->assertCreated()->json();
        $this->assertSame(26, $venta['lineas'][0]['precio_lista']);
        $this->assertEqualsWithDelta(23.40, $venta['lineas'][0]['precio_unitario'], 0.001);
        $this->assertSame($promo['nombre'], $venta['lineas'][0]['promocion']);

        $this->cambiarA('administradora');
        $this->postJson("/api/promociones/{$promo['id_promocion']}/cancelar")->assertOk()->assertJsonPath('estado', 'CANCELADA');
    }

    public function test_crear_usuario_tecnico_que_luego_se_desactiva(): void
    {
        $empleado = $this->postJson('/api/catalogo/empleados', [
            'dni' => (string) random_int(10000000, 99999999), 'nombre_empleado' => 'Empleado de prueba', 'cargo' => 'Técnico de farmacia',
        ])->assertCreated()->json();
        $nombre = 'prueba'.random_int(1000, 9999);

        $usuario = $this->postJson('/api/usuarios', [
            'id_empleado' => $empleado['id_empleado'], 'usuario' => $nombre, 'clave' => 'ClaveSegura1', 'rol' => 'RECEPCIONISTA',
        ])->assertCreated()->assertJsonMissing(['clave_hash'])->json();

        $this->cerrarSesion();
        $this->postJson('/api/auth/login', ['usuario' => $nombre, 'clave' => 'ClaveSegura1'])->assertOk()->assertJsonPath('rol_etiqueta', 'Técnico');

        $this->cambiarA('administradora');
        $this->putJson("/api/usuarios/{$usuario['id_usuario']}", ['activo' => false])->assertOk()->assertJsonPath('activo', false);

        $this->cerrarSesion();
        $this->postJson('/api/auth/login', ['usuario' => $nombre, 'clave' => 'ClaveSegura1'])->assertUnauthorized();
    }

    public function test_crear_tecnico_con_su_empleado_en_un_paso_y_su_nombre_aparece_al_vender(): void
    {
        $nombre = 'tec'.random_int(1000, 9999);
        $this->postJson('/api/usuarios', [
            'usuario' => $nombre, 'clave' => 'ClaveSegura1', 'rol' => 'RECEPCIONISTA',
            'empleado' => ['dni' => (string) random_int(10000000, 99999999), 'nombre_empleado' => 'Carla Pinedo Ríos', 'cargo' => 'Técnica de farmacia'],
        ])->assertCreated()->assertJsonPath('nombre_empleado', 'Carla Pinedo Ríos')->assertJsonPath('cargo', 'Técnica de farmacia');

        $this->cerrarSesion();
        $this->postJson('/api/auth/login', ['usuario' => $nombre, 'clave' => 'ClaveSegura1'])->assertOk()
            ->assertJsonPath('nombre', 'Carla Pinedo Ríos')->assertJsonPath('rol_etiqueta', 'Técnico');
        $this->postJson('/api/ventas', [
            'tipo_comprobante' => 'BOLETA', 'numero_comprobante' => $this->numeroUnico('B004'),
            'lineas' => [['id_lote' => 5, 'cantidad' => 1]],
        ])->assertCreated()->assertJsonPath('vendedor', 'Carla Pinedo Ríos');
    }

    public function test_el_administrador_no_registra_ventas(): void
    {
        $this->postJson('/api/ventas', [
            'tipo_comprobante' => 'BOLETA', 'numero_comprobante' => $this->numeroUnico('B005'),
            'lineas' => [['id_lote' => 5, 'cantidad' => 1]],
        ])->assertForbidden()->assertJsonPath('mensaje', 'Esta operación la registra el personal técnico con su propia cuenta.');
    }

    public function test_el_administrador_no_puede_desactivarse_a_si_mismo(): void
    {
        $yo = $this->getJson('/api/auth/sesion')->json('id_usuario');
        $this->putJson("/api/usuarios/{$yo}", ['activo' => false])->assertUnprocessable();
    }

    public function test_no_se_cierra_el_mes_en_curso(): void
    {
        $this->postJson('/api/cierres', ['anio' => now()->year, 'mes' => now()->month])
            ->assertUnprocessable()
            ->assertJson(fn ($json) => $json->where('mensaje', fn ($m) => str_contains($m, 'aún no termina'))->etc());
    }

    public function test_reportes_de_ganancias(): void
    {
        $this->getJson('/api/reportes/mensual?anio=2026')->assertOk()
            ->assertJsonPath('0.mes', 8)->assertJsonPath('0.estado', 'CERRADO')->assertJsonPath('0.ganancia', 86);
        $this->getJson('/api/reportes/anual')->assertOk()->assertJsonPath('0.anio', 2026);
        $this->getJson('/api/reportes/valorizacion')->assertOk()->assertJsonStructure(['productos', 'totales', 'alertas']);
        $this->getJson('/api/reportes/promociones')->assertOk()->assertJsonFragment(['promocion' => 'Aniversario Botica Brisas']);
        $this->getJson('/api/cierres')->assertOk()->assertJsonCount(3);
    }

    public function test_cambio_de_precio_queda_en_el_historial_con_el_empleado(): void
    {
        $this->putJson('/api/productos/10', ['precio_venta' => 27.00])->assertOk()->assertJsonPath('precio_venta', 27);
        $this->getJson('/api/productos/10/precios')->assertOk()
            ->assertJsonPath('0.precio_nuevo', 27)
            ->assertJsonPath('0.origen', 'MANUAL')
            ->assertJsonPath('0.responsable', 'Administradora');
    }
}
