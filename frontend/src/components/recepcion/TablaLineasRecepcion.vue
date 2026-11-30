<template>
  <div class="tabla-contenedor">
    <table class="tabla">
      <thead><tr><th>Código Lote</th><th class="num">Cantidad</th><th class="num">Costo Unitario</th><th class="num">Subtotal</th></tr></thead>
      <tbody>
        <tr v-for="l in lineas" :key="l.codigo_lote">
          <td class="codigo">{{ l.codigo_lote }}</td>
          <td class="num">{{ l.cantidad_recibida }}</td>
          <td class="num">{{ soles(l.costo_unitario) }}</td>
          <td class="num">{{ soles(l.subtotal) }}</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup>
import { soles } from '@/utils/formato';

defineProps({ lineas: { type: Array, default: () => [] } });
</script>
