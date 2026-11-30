<template>
  <div class="tabla-contenedor">
    <table class="tabla">
      <thead>
        <tr><th>Código Lote</th><th>Producto</th><th class="num">Cantidad</th><th class="num">Precio Unit.</th><th>Promoción</th><th class="num">Subtotal</th></tr>
      </thead>
      <tbody>
        <tr v-for="l in venta.lineas" :key="l.id_detalle_venta">
          <td class="codigo">{{ l.codigo_lote }}</td>
          <td>{{ l.producto }}</td>
          <td class="num">{{ l.cantidad }}</td>
          <td class="num">
            <span v-if="l.precio_unitario !== l.precio_lista" class="tachado">{{ soles(l.precio_lista) }}</span>
            {{ soles(l.precio_unitario) }}
          </td>
          <td><span v-if="l.promocion" class="chip">{{ l.promocion }}</span><span v-else-if="l.precio_unitario !== l.precio_lista" class="texto-gris">Descuento manual</span><span v-else class="texto-gris">—</span></td>
          <td class="num">{{ soles(l.subtotal) }}</td>
        </tr>
      </tbody>
    </table>
  </div>
  <div class="totales">
    <span v-if="venta.descuento_total > 0" class="texto-gris">Descuentos: {{ soles(venta.descuento_total) }}</span>
    <span>Total comprobante <strong>{{ soles(venta.total) }}</strong></span>
  </div>
</template>

<script setup>
import { soles } from '@/utils/formato';

defineProps({ venta: { type: Object, required: true } });
</script>

<style scoped>
.totales { display: flex; justify-content: flex-end; align-items: baseline; gap: 22px; padding-top: 14px; font-size: 14px; }
.totales strong { font-size: 22px; color: var(--titulo); margin-left: 8px; }
</style>
