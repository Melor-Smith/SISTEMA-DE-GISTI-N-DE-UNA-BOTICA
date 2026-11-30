<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Lote usado: 7 (NAP550-NP1204, stock 4, costo 28,00, precio 38,00). */
class RecepcionTest extends TestCase
{
    public function test_el_vendedor_recibe_un_lote_nuevo_y_uno_existente_y_ve_el_aviso_de_precio(): void
    {
        $this->iniciarSesion('mrios');
        $numeroLote = 'T'.random_int(100000, 999999);

        $r = $this->postJson('/api/recepciones', [
            'id_proveedor' => 1,
            'numero_documento' => $this->numeroUnico('F777'),
            'fecha_recepcion' => now()->toDateString(),
            'lineas' => [
                // Naproxeno más caro: el costo sube y el precio sube solo (RN-17)
                ['id_lote' => 7, 'cantidad_recibida' => 10, 'costo_unitario' => 32.00],
                // Lote nuevo de Omeprazol
                ['id_producto' => 8, 'numero_lote' => $numeroLote, 'fecha_vencimiento' => '2028-12-31',
                    'cantidad_recibida' => 5, 'costo_unitario' => 13.50],
            ],
        ])->assertCreated()
            ->assertJsonPath('responsable', 'María Fernanda Ríos Pinedo')
            ->assertJsonCount(2, 'lineas')
            ->assertJsonPath('avisos_precio.0.codigo_producto', 'NAP550')
            ->assertJsonPath('avisos_precio.0.precio_anterior', 38)
            ->assertJsonPath('avisos_precio.0.precio_nuevo', 41.2)
            ->json();

        $this->assertEqualsWithDelta(387.5, $r['total'], 0.001);

        $lotes = collect($this->getJson('/api/productos/8')->json('lotes'));
        $this->assertSame(5, $lotes->firstWhere('numero_lote', $numeroLote)['stock_actual']);
    }

    public function test_la_misma_factura_no_se_registra_dos_veces(): void
    {
        $this->iniciarSesion('mrios');
        $this->postJson('/api/recepciones', [
            'id_proveedor' => 1,
            'numero_documento' => 'F001-004512',
            'fecha_recepcion' => now()->toDateString(),
            'lineas' => [['id_lote' => 3, 'cantidad_recibida' => 1, 'costo_unitario' => 11]],
        ])->assertStatus(409)->assertJsonPath('restriccion', 'uq_recepcion_documento');
    }

    public function test_lote_existente_con_otro_vencimiento_se_rechaza(): void
    {
        $this->iniciarSesion('mrios');
        $this->postJson('/api/recepciones', [
            'id_proveedor' => 2,
            'numero_documento' => $this->numeroUnico('F778'),
            'fecha_recepcion' => now()->toDateString(),
            'lineas' => [['id_producto' => 1, 'numero_lote' => 'L2455', 'fecha_vencimiento' => '2030-01-01',
                'cantidad_recibida' => 1, 'costo_unitario' => 8]],
        ])->assertUnprocessable()->assertJsonPath('linea', null)
            ->assertJson(fn ($json) => $json->where('mensaje', fn ($m) => str_contains($m, 'ya existe con vencimiento 2028-02-29'))->etc());
    }

    public function test_el_kardex_muestra_la_recepcion(): void
    {
        $this->iniciarSesion('mrios');
        $this->getJson('/api/lotes/SRO001-SR0098/kardex')
            ->assertOk()
            ->assertJsonPath('saldo_actual', 8)
            ->assertJsonPath('movimientos.1.operacion', 'DEVOLUCION')
            ->assertJsonPath('movimientos.1.motivo', 'Cajas con sobres rotos');
    }
}
