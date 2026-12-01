<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Rol Técnico (db/07_tecnico.sql): registra ventas, compras, bajas, ajustes
 * y proveedores, y solo ve sus propias ventas del día (seguridad por filas).
 * Lotes usados: 5 (AMO500-AM8102, stock 25) y 14 (IBU400-IB1015, stock 40).
 */
class TecnicoTest extends TestCase
{
    private function vender(int $idLote, int $cantidad): array
    {
        return $this->postJson('/api/ventas', [
            'tipo_comprobante' => 'BOLETA',
            'numero_comprobante' => $this->numeroUnico('B003'),
            'lineas' => [['id_lote' => $idLote, 'cantidad' => $cantidad]],
        ])->assertCreated()->json();
    }

    public function test_el_tecnico_solo_ve_sus_ventas_del_dia(): void
    {
        $this->iniciarSesion('ltorres');
        $mia = $this->vender(5, 1);

        $lista = $this->getJson('/api/ventas')->assertOk()->json();
        $this->assertContains($mia['numero_comprobante'], array_column($lista, 'numero_comprobante'));
        $this->assertSame(['Luis Alberto Torres Vela'], array_values(array_unique(array_column($lista, 'vendedor'))));
        $this->assertNotContains('B001-000101', array_column($lista, 'numero_comprobante')); // venta de agosto

        // Una venta antigua no existe para el técnico
        $this->getJson('/api/ventas/1')->assertNotFound();

        // Otro técnico no ve la venta de ltorres
        $this->cambiarA('mrios');
        $this->assertNotContains($mia['numero_comprobante'], array_column($this->getJson('/api/ventas')->json(), 'numero_comprobante'));
        $this->getJson("/api/ventas/{$mia['id_venta']}")->assertNotFound();

        // El administrador ve todas
        $this->cambiarA('administradora');
        $todas = array_column($this->getJson('/api/ventas')->json(), 'numero_comprobante');
        $this->assertContains($mia['numero_comprobante'], $todas);
        $this->assertContains('B001-000101', $todas);
    }

    public function test_el_siguiente_numero_cuenta_todas_las_ventas(): void
    {
        $this->iniciarSesion('mrios');
        $numero = $this->getJson('/api/ventas/siguiente-numero?tipo=BOLETA')->assertOk()->json('numero_comprobante');

        // En los datos de prueba la última boleta B001 es la 000215
        $this->assertMatchesRegularExpression('/^B001-\d{6}$/', $numero);
        $this->assertGreaterThan(215, (int) substr($numero, 5));
    }

    public function test_el_tecnico_registra_bajas_y_ajustes_pero_no_devoluciones(): void
    {
        $this->iniciarSesion('mrios');

        $this->postJson('/api/movimientos', ['id_lote' => 14, 'tipo_movimiento' => 'BAJA', 'cantidad' => 1, 'motivo' => 'Blíster roto'])
            ->assertCreated()->assertJsonPath('lote.codigo_lote', 'IBU400-IB1015');
        $this->postJson('/api/movimientos', ['id_lote' => 14, 'tipo_movimiento' => 'ENTRADA', 'cantidad' => 1, 'motivo' => 'Conteo físico'])
            ->assertCreated();

        $this->postJson('/api/movimientos', [
            'id_lote' => 14, 'tipo_movimiento' => 'DEVOLUCION', 'id_recepcion' => 5, 'cantidad' => 1, 'motivo' => 'Prueba',
        ])->assertUnprocessable()->assertJsonPath('mensaje', 'Solo el administrador registra devoluciones al proveedor');
    }

    public function test_el_tecnico_registra_un_proveedor(): void
    {
        $this->iniciarSesion('ltorres');
        $ruc = '20'.random_int(100000000, 999999999);

        $this->postJson('/api/proveedores', ['ruc' => $ruc, 'razon_social' => 'Droguería de Prueba S.A.C.'])
            ->assertCreated()->assertJsonPath('ruc', $ruc);
        $this->assertContains($ruc, array_column($this->getJson('/api/catalogo')->json('proveedores'), 'ruc'));
    }
}
