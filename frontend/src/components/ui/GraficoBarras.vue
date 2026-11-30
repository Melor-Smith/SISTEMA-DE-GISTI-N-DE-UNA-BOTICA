<template>
  <div class="grafico">
    <div class="leyenda">
      <span v-for="s in series" :key="s.campo"><i :style="{ background: s.color }"></i>{{ s.nombre }}</span>
    </div>
    <p v-if="!grupos.length" class="cargando">Sin datos para mostrar.</p>
    <svg v-else :viewBox="`0 0 ${ancho} ${alto}`" preserveAspectRatio="xMidYMid meet" role="img" :aria-label="titulo">
      <g v-for="(y, i) in lineasGuia" :key="'g' + i">
        <line :x1="margenIzq" :x2="ancho - 10" :y1="y.pos" :y2="y.pos" stroke="#e6edeb" />
        <text :x="margenIzq - 8" :y="y.pos + 4" text-anchor="end" class="eje">{{ y.etiqueta }}</text>
      </g>
      <g v-for="(g, gi) in grupos" :key="g.etiqueta">
        <g v-for="(s, si) in series" :key="s.campo">
          <rect :x="xBarra(gi, si)" :y="yValor(g.datos[s.campo])" :width="anchoBarra" rx="3"
                :height="Math.max(0, alto - margenAbajo - yValor(g.datos[s.campo]))" :fill="s.color" />
          <text :x="xBarra(gi, si) + anchoBarra / 2" :y="yValor(g.datos[s.campo]) - 6" text-anchor="middle"
                class="valor" :fill="si === 0 ? 'var(--primario)' : '#6b7c7a'">{{ abreviar(g.datos[s.campo]) }}</text>
        </g>
        <text :x="centroGrupo(gi)" :y="alto - 10" text-anchor="middle" class="eje-x">{{ g.etiqueta }}</text>
      </g>
    </svg>
  </div>
</template>

<script setup>
import { computed } from 'vue';

/**
 * Barras agrupadas en SVG, sin librerías.
 * grupos: [{ etiqueta: 'Ago', datos: { ingresos: 298, ganancia: 86 } }]
 * series: [{ campo: 'ingresos', nombre: 'Ingresos', color: '#1B7F79' }]
 */
const props = defineProps({
  grupos: { type: Array, default: () => [] },
  series: { type: Array, default: () => [] },
  titulo: { type: String, default: 'Gráfico' },
  alto: { type: Number, default: 240 },
});

const ancho = 640;
const margenIzq = 52;
const margenAbajo = 30;
const margenArriba = 22;

const maximo = computed(() => {
  const valores = props.grupos.flatMap((g) => props.series.map((s) => Number(g.datos[s.campo]) || 0));
  const m = Math.max(1, ...valores);
  const paso = 10 ** Math.floor(Math.log10(m));
  return Math.ceil(m / paso) * paso;
});

const lineasGuia = computed(() =>
  [0, 1, 2, 3].map((i) => {
    const valor = (maximo.value / 3) * i;
    return { pos: yValor(valor), etiqueta: `S/ ${abreviar(valor)}` };
  }),
);

const anchoGrupo = computed(() => (ancho - margenIzq - 20) / Math.max(1, props.grupos.length));
const anchoBarra = computed(() => Math.min(34, (anchoGrupo.value * 0.6) / Math.max(1, props.series.length)));

function yValor(v) {
  const util = props.alto - margenAbajo - margenArriba;
  return props.alto - margenAbajo - (Math.max(0, Number(v) || 0) / maximo.value) * util;
}
function centroGrupo(i) {
  return margenIzq + anchoGrupo.value * i + anchoGrupo.value / 2;
}
function xBarra(gi, si) {
  const total = anchoBarra.value * props.series.length + 8 * (props.series.length - 1);
  return centroGrupo(gi) - total / 2 + si * (anchoBarra.value + 8);
}
function abreviar(v) {
  const n = Number(v) || 0;
  if (n >= 1000) return `${(n / 1000).toFixed(n >= 10000 ? 0 : 1)}k`;
  return Number.isInteger(n) ? String(n) : n.toFixed(n < 100 ? 2 : 0);
}
</script>

<style scoped>
.grafico svg { width: 100%; height: 270px; display: block; }
.leyenda { display: flex; gap: 18px; font-size: 12px; color: var(--gris); margin-bottom: 8px; }
.leyenda i { display: inline-block; width: 10px; height: 10px; border-radius: 2px; margin-right: 6px; vertical-align: -1px; }
.eje { font-size: 10px; fill: #8a9896; }
.eje-x { font-size: 12px; fill: #4d5e5c; }
.valor { font-size: 10.5px; font-weight: 600; }
</style>
