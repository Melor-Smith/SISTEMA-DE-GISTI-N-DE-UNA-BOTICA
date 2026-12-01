<template>
  <svg :width="tamano" :height="tamano" viewBox="0 0 24 24" fill="none" stroke="currentColor"
       stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path v-for="(d, i) in trazos" :key="i" :d="d" />
  </svg>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  nombre: { type: String, required: true },
  tamano: { type: [Number, String], default: 20 },
});

const ICONOS = {
  inicio: ['M3 10.5 12 3l9 7.5', 'M5 9.5V21h14V9.5', 'M10 21v-6h4v6'],
  productos: ['M3 7.5 12 3l9 4.5-9 4.5-9-4.5Z', 'M3 7.5V17l9 4.5 9-4.5V7.5', 'M12 12v9.5'],
  recepcion: ['M12 3v12', 'm7 10 5 5 5-5', 'M4 17v3h16v-3'],
  ventas: ['M3 4h2l2.4 11.2a1 1 0 0 0 1 .8h9.2a1 1 0 0 0 1-.8L20.5 8H6', 'M9 20h.01', 'M17 20h.01'],
  movimientos: ['M4 8h14', 'm14 4 4 4-4 4', 'M20 16H6', 'm10 12-4 4 4 4'],
  reportes: ['M4 20V4', 'M4 20h16', 'M8 16v-5', 'M12 16V8', 'M16 16v-3'],
  proveedores: ['M3 21h18', 'M5 21V8l7-5 7 5v13', 'M9 21v-6h6v6', 'M9 10h.01M15 10h.01'],
  promociones: ['M20 12.5 12.5 20a1.4 1.4 0 0 1-2 0L3 12.5V4h8.5L20 12.5a1.4 1.4 0 0 1 0 0Z', 'M7.5 8h.01'],
  usuarios: ['M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2', 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z', 'M22 21v-2a4 4 0 0 0-3-3.9', 'M16 3.1a4 4 0 0 1 0 7.8'],
  catalogo: ['M4 6h16', 'M4 12h16', 'M4 18h10'],
  salir: ['M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4', 'm16 17 5-5-5-5', 'M21 12H9'],
  buscar: ['M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16Z', 'm21 21-4.3-4.3'],
  mas: ['M12 5v14', 'M5 12h14'],
  cerrar: ['M18 6 6 18', 'm6 6 12 12'],
  info: ['M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z', 'M12 16v-4', 'M12 8h.01'],
  check: ['m5 12 5 5L20 7'],
  alerta: ['M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z', 'M12 9v4', 'M12 17h.01'],
  descargar: ['M12 3v12', 'm7 10 5 5 5-5', 'M5 21h14'],
  editar: ['M12 20h9', 'M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z'],
  basura: ['M3 6h18', 'M8 6V4h8v2', 'M19 6l-1 14H6L5 6'],
  llave: ['M15.5 7.5a3.5 3.5 0 1 1-7 0 3.5 3.5 0 0 1 7 0Z', 'M12 11v10', 'M12 17h3', 'M12 21h3'],
  menu: ['M4 6h16', 'M4 12h16', 'M4 18h16'],
  tendencia: ['m3 17 6-6 4 4 8-8', 'M14 7h7v7'],
  billetera: ['M3 7h15a3 3 0 0 1 3 3v7a3 3 0 0 1-3 3H3V7Z', 'M3 7l13-4v4', 'M17 14h.01'],
  objetivo: ['M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z', 'M12 18a6 6 0 1 0 0-12 6 6 0 0 0 0 12Z', 'M12 14a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z'],
  porcentaje: ['M19 5 5 19', 'M6.5 9a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z', 'M17.5 20a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z'],
};

const trazos = computed(() => ICONOS[props.nombre] ?? ICONOS.info);
</script>
