<template>
  <span class="insignia" :class="clase"><i v-if="clase !== 'neutro'" class="punto"></i><slot>{{ texto }}</slot></span>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  texto: { type: String, default: '' },
  tipo: { type: String, default: null }, // ok | alerta | error | neutro
});

// Colores por valor, según la guía del prototipo
const OK = ['NORMAL', 'CORRECTO', 'EMITIDA', 'RECEPCION', 'VENTA', 'ENTRADA', 'ACTIVA', 'VIGENTE', 'CERRADO', 'ACTIVO', 'MANUAL'];
const ALERTA = ['STOCK BAJO', 'MARGEN BAJO', 'DEVOLUCION', 'SALIDA', 'ABIERTO', 'POR VENCER', 'AUTOMATICO', 'SIN COMPRAS', 'PROGRAMADA'];
const ERROR = ['AGOTADO', 'BAJA', 'PRECIO BAJO EL COSTO', 'ANULADA', 'CANCELADA', 'VENCIDO', 'INACTIVO'];

const clase = computed(() => {
  if (props.tipo) return props.tipo;
  const t = (props.texto || '').toUpperCase();
  if (OK.includes(t)) return 'ok';
  if (ALERTA.includes(t)) return 'alerta';
  if (ERROR.includes(t)) return 'error';
  return 'neutro';
});
</script>

<style scoped>
.insignia {
  display: inline-flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase;
  letter-spacing: 0.02em; padding: 4px 9px; border-radius: 999px; white-space: nowrap;
}
.punto { width: 6px; height: 6px; border-radius: 50%; background: currentColor; flex-shrink: 0; }
:root[data-tema='oscuro'] .punto { box-shadow: 0 0 8px currentColor; }
.ok { background: var(--ok-bg); color: var(--ok); }
.alerta { background: var(--alerta-bg); color: var(--alerta); }
.error { background: var(--error-bg); color: var(--error); }
.neutro { background: var(--segmentado-bg); color: var(--gris); border: 1px solid var(--linea); }
</style>
