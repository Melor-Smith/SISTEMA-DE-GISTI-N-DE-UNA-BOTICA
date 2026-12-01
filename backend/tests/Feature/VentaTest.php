<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Lotes usados: 2 (PAR500-L2455, stock 55) y 1 (PAR500-L2401, stock 0). */
class VentaTest extends TestCase
{
    private function stockDelLote2(): int
    {
        $lotes = $this->getJson('/api/productos/1')->assertOk()->json('lotes');

        return collect($lotes)->firstWhere('id_lote', 2)['stock_actual'];
    }

    public function test_el_tecnico_registra_una_venta_y_la_base_pone_el_precio_y_descuenta_el_stock(): void
    {
        $this->iniciarSesion('ltorres');
        $antes = $this->stockDelLote2();
        $numero = $this->numeroUnico('B001');

        $this->postJson('/api/ventas', [
            'tipo_comprobante' => 'BOLETA',
            'numero_comprobante' => $numero,
            'lineas' => [['id_lote' => 2, 'cantidad' => 2]],
        ])->assertCreated()
            ->assertJsonPath('numero_comprobante', $numero)
            ->assertJsonPath('estado', 'EMITIDA')
            ->assertJsonPath('vendedor', 'Luis Alberto Torres Vela')
            ->assertJsonPath('lineas.0.precio_lista', 12)
            ->assertJsonPath('lineas.0.precio_unitario', 12)
            ->assertJsonPath('total', 24)
            ->assertJsonMissingPath('lineas.0.costo_unitario');

        $this->assertSame($antes - 2, $this->stockDelLote2());
    }

    public function test_vender_mas_del_stock_muestra_el_mensaje_rn08_y_no_guarda_nada(): void
    {
        $this->iniciarSesion('ltorres');
        $numero = $this->numeroUnico('B001');

        $this->postJson('/api/ventas', [
            'tipo_comprobante' => 'BOLETA',
            'numero_comprobante' => $numero,
            'lineas' => [['id_lote' => 2, 'cantidad' => 1], ['id_lote' => 1, 'cantidad' => 5]],
        ])->assertUnprocessable()
            ->assertJsonPath('mensaje', 'RN-08: el lote 1 tiene 0 unidades y se intenta vender 5')
            ->assertJsonPath('linea', 2);

        // La primera línea también se deshizo: la venta no existe.
        $this->assertNotContains($numero, array_column($this->getJson('/api/ventas')->json(), 'numero_comprobante'));
    }

    public function test_el_precio_manual_no_puede_bajar_del_costo(): void
    {
        $this->iniciarSesion('ltorres');
        $this->postJson('/api/ventas', [
            'tipo_comprobante' => 'BOLETA',
            'numero_comprobante' => $this->numeroUnico('B001'),
            'lineas' => [['id_lote' => 2, 'cantidad' => 1, 'precio_unitario' => 0.01]],
        ])->assertUnprocessable()
            ->assertJsonPath('codigo', 'P0001')
            ->assertJson(fn ($json) => $json->where('mensaje', fn ($m) => str_starts_with($m, 'RN-20: el precio manual'))->etc());
    }

    public function test_factura_sin_ruc_explica_la_regla(): void
    {
        $this->iniciarSesion('ltorres');
        $this->postJson('/api/ventas', [
            'tipo_comprobante' => 'FACTURA',
            'numero_comprobante' => $this->numeroUnico('F001'),
            'lineas' => [['id_lote' => 2, 'cantidad' => 1]],
        ])->assertUnprocessable()
            ->assertJsonPath('restriccion', 'ck_venta_cliente')
            ->assertJson(fn ($json) => $json->where('mensaje', fn ($m) => str_starts_with($m, 'La factura exige el RUC'))->etc());
    }

    public function test_comprobante_repetido(): void
    {
        $this->iniciarSesion('ltorres');
        $this->postJson('/api/ventas', [
            'tipo_comprobante' => 'BOLETA',
            'numero_comprobante' => 'B001-000101',
            'lineas' => [['id_lote' => 2, 'cantidad' => 1]],
        ])->assertStatus(409)->assertJsonPath('mensaje', 'Ese número de comprobante ya existe (RN-18).');
    }

    public function test_el_tecnico_no_anula_y_el_administrador_si(): void
    {
        $this->iniciarSesion('ltorres');
        $venta = $this->postJson('/api/ventas', [
            'tipo_comprobante' => 'BOLETA',
            'numero_comprobante' => $this->numeroUnico('B001'),
            'lineas' => [['id_lote' => 2, 'cantidad' => 3]],
        ])->assertCreated()->json();
        $stockTrasVenta = $this->stockDelLote2();

        $this->postJson("/api/ventas/{$venta['id_venta']}/anular", ['motivo' => 'Error de digitación'])->assertForbidden();

        $this->cambiarA('administradora');
        $this->postJson("/api/ventas/{$venta['id_venta']}/anular", ['motivo' => 'Error de digitación'])
            ->assertOk()
            ->assertJsonPath('estado', 'ANULADA')
            ->assertJsonPath('anulado_por', 'Administradora')
            ->assertJsonPath('motivo_anulacion', 'Error de digitación');

        $this->assertSame($stockTrasVenta + 3, $this->stockDelLote2());
    }

    public function test_siguiente_numero_de_comprobante(): void
    {
        $this->iniciarSesion('ltorres');
        $this->getJson('/api/ventas/siguiente-numero?tipo=FACTURA')
            ->assertOk()
            ->assertJson(fn ($json) => $json->where('tipo', 'FACTURA')
                ->where('numero_comprobante', fn ($n) => str_starts_with($n, 'F001-')));
    }

    public function test_lotes_vendibles_sugieren_el_que_vence_antes(): void
    {
        $this->iniciarSesion('ltorres');
        $lotes = $this->getJson('/api/lotes/vendibles?q=Ibuprofeno')->assertOk()->json();

        $this->assertNotEmpty($lotes);
        $this->assertTrue($lotes[0]['sugerido']);
        $this->assertSame('IBU400-IB0932', $lotes[0]['codigo_lote']);
    }
}
