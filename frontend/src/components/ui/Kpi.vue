<template>
  <div class="kpi" :class="{ destacado }">
    <div class="fila">
      <span class="etiqueta">{{ etiqueta }}</span>
      <span v-if="icono" class="icono"><Icono :nombre="icono" :tamano="18" /></span>
    </div>
    <strong :class="{ verde: destacado }">{{ valor }}</strong>
    <div class="pie">
      <span v-if="detalle" class="detalle">{{ detalle }}</span>
      <span v-if="tendencia" class="tendencia" :class="tendencia.valor >= 0 ? 'sube' : 'baja'" :title="tendencia.texto">
        {{ tendencia.valor >= 0 ? '↑' : '↓' }} {{ formatoTendencia }}
        <small>{{ tendencia.texto }}</small>
      </span>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import Icono from './Icono.vue';

/**
 * tendencia: { valor: -8.6, texto: 'Nov vs Oct', unidad: '%' | 'pts' }
 * Se calcula siempre con datos reales (ver InicioView y ReportesView).
 */
const props = defineProps({
  etiqueta: String,
  valor: [String, Number],
  detalle: String,
  destacado: Boolean,
  icono: String,
  tendencia: { type: Object, default: null },
});

const formatoTendencia = computed(() => {
  const t = props.tendencia;
  const n = Math.abs(t.valor).toFixed(1).replace('.', ',');
  return t.unidad === 'pts' ? `${n} pts` : `${n} %`;
});
</script>

<style scoped>
.kpi {
  position: relative; overflow: hidden; background: var(--superficie); border-radius: var(--radio); box-shadow: var(--sombra);
  padding: 18px 20px; display: flex; flex-direction: column; gap: 8px; transition: transform .2s, box-shadow .25s;
}
.kpi:hover { transform: translateY(-2px); box-shadow: var(--sombra-hover); }
:root[data-tema='oscuro'] .kpi {
  background: radial-gradient(400px 120px at 100% 0%, rgba(79, 214, 177, 0.08), transparent 70%), var(--superficie);
}
.kpi.destacado { border-left: 3px solid var(--primario); }
.fila { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
.etiqueta { font-size: 13px; color: var(--gris); }
.icono {
  width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center;
  color: var(--primario-texto); background: var(--fila-activa);
}
:root[data-tema='oscuro'] .icono { box-shadow: 0 0 14px rgba(31, 163, 134, 0.25); }
strong { font-size: 26px; font-weight: 600; color: var(--titulo); letter-spacing: -0.01em; font-variant-numeric: tabular-nums; }
.verde { color: var(--primario-texto); }
:root[data-tema='oscuro'] .verde { text-shadow: 0 0 18px rgba(79, 214, 177, 0.35); }
.pie { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; min-height: 20px; }
.detalle { font-size: 12px; color: var(--gris); }
.tendencia {
  display: inline-flex; align-items: center; gap: 4px; font-size: 11.5px; font-weight: 700; padding: 2px 8px; border-radius: 999px;
}
.tendencia small { font-weight: 500; opacity: .8; }
.sube { background: var(--ok-bg); color: var(--ok); }
.baja { background: var(--error-bg); color: var(--error); }
</style>
