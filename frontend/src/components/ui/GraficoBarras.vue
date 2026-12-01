<template>
  <div class="grafico">
    <div class="leyenda">
      <span v-for="(s, si) in series" :key="s.campo"><i :class="`muestra-${si + 1}`"></i>{{ s.nombre }}</span>
    </div>
    <p v-if="!grupos.length" class="cargando">Sin datos para mostrar.</p>

    <div v-else class="lienzo" @mouseleave="activo = null">
      <svg :viewBox="`0 0 ${ancho} ${alto}`" preserveAspectRatio="xMidYMid meet" role="img" :aria-label="titulo">
        <defs>
          <linearGradient v-for="(s, si) in series" :id="`${uid}-g${si + 1}`" :key="s.campo" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" :style="`stop-color: var(--serie-${si + 1}-luz)`" />
            <stop offset="100%" :style="`stop-color: var(--serie-${si + 1})`" />
          </linearGradient>
          <filter :id="`${uid}-brillo`" x="-50%" y="-50%" width="200%" height="200%">
            <feGaussianBlur stdDeviation="5" result="b" />
            <feMerge><feMergeNode in="b" /><feMergeNode in="SourceGraphic" /></feMerge>
          </filter>
        </defs>

        <g v-for="(y, i) in lineasGuia" :key="'g' + i">
          <line :x1="margenIzq" :x2="ancho - 10" :y1="y.pos" :y2="y.pos" class="guia" />
          <text :x="margenIzq - 8" :y="y.pos + 4" text-anchor="end" class="eje">{{ y.etiqueta }}</text>
        </g>

        <g v-for="(g, gi) in grupos" :key="g.etiqueta" :class="{ apagado: activo !== null && activo !== gi }" class="grupo">
          <rect v-if="activo === gi" :x="centroGrupo(gi) - anchoGrupo / 2 + 6" :y="margenArriba - 8" :width="anchoGrupo - 12"
                :height="alto - margenAbajo - margenArriba + 8" rx="8" class="resalte" />
          <g v-for="(s, si) in series" :key="s.campo">
            <g class="barra" :style="{ animationDelay: `${gi * 70 + si * 40}ms` }"
               :filter="activo === gi ? `url(#${uid}-brillo)` : null">
              <rect :x="xBarra(gi, si)" :y="yValor(g.datos[s.campo])" :width="anchoBarra" rx="4"
                    :height="altoBarra(g.datos[s.campo])" :fill="`url(#${uid}-g${si + 1})`" />
              <!-- volumen: cara lateral más oscura y borde de luz arriba -->
              <rect :x="xBarra(gi, si) + anchoBarra * 0.66" :y="yValor(g.datos[s.campo])" :width="anchoBarra * 0.34" rx="3"
                    :height="altoBarra(g.datos[s.campo])" class="cara" />
              <rect :x="xBarra(gi, si) + 2" :y="yValor(g.datos[s.campo])" :width="anchoBarra - 4" height="3" rx="1.5"
                    class="luz" :class="{ oculta: altoBarra(g.datos[s.campo]) < 6 }" />
            </g>
            <text :x="xBarra(gi, si) + anchoBarra / 2" :y="yValor(g.datos[s.campo]) - 7" text-anchor="middle"
                  class="valor" :class="si === 0 ? 'valor-1' : 'valor-2'">{{ abreviar(g.datos[s.campo]) }}</text>
          </g>
          <text :x="centroGrupo(gi)" :y="alto - 9" text-anchor="middle" class="eje-x">{{ g.etiqueta }}</text>
          <!-- zona para el mouse -->
          <rect :x="centroGrupo(gi) - anchoGrupo / 2" :y="0" :width="anchoGrupo" :height="alto" class="zona"
                @mouseenter="activo = gi" />
        </g>
      </svg>

      <Transition name="aparecer">
        <div v-if="activo !== null" class="globo" :style="estiloGlobo">
          <strong>{{ grupos[activo].titulo ?? grupos[activo].etiqueta }}</strong>
          <span v-for="(s, si) in series" :key="s.campo">
            <i :class="`muestra-${si + 1}`"></i>{{ s.nombre }}<b>{{ soles(grupos[activo].datos[s.campo]) }}</b>
          </span>
        </div>
      </Transition>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { soles } from '@/utils/formato';

/**
 * Barras agrupadas en SVG, sin librerías. Colores del tema (--serie-1, --serie-2).
 * grupos: [{ etiqueta: 'Ago', titulo: 'Agosto 2026', datos: { ingresos: 298, ganancia: 86 } }]
 * series: [{ campo: 'ingresos', nombre: 'Ingresos' }, { campo: 'ganancia', nombre: 'Ganancias' }]
 */
const props = defineProps({
  grupos: { type: Array, default: () => [] },
  series: { type: Array, default: () => [] },
  titulo: { type: String, default: 'Gráfico' },
  alto: { type: Number, default: 240 },
});

const uid = `gb${Math.random().toString(36).slice(2, 8)}`;
const ancho = 640;
const margenIzq = 52;
const margenAbajo = 30;
const margenArriba = 24;
const activo = ref(null);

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

const estiloGlobo = computed(() => {
  const x = (centroGrupo(activo.value) / ancho) * 100;
  const alto = Math.max(...props.series.map((s) => Number(props.grupos[activo.value].datos[s.campo]) || 0));
  const y = (yValor(alto) / props.alto) * 100;
  return { left: `${Math.min(82, Math.max(18, x))}%`, top: `${Math.max(0, y - 6)}%` };
});

function yValor(v) {
  const util = props.alto - margenAbajo - margenArriba;
  return props.alto - margenAbajo - (Math.max(0, Number(v) || 0) / maximo.value) * util;
}
function altoBarra(v) {
  return Math.max(0, props.alto - margenAbajo - yValor(v));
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
.lienzo { position: relative; }
.grafico svg { width: 100%; height: 270px; display: block; overflow: visible; }
.leyenda { display: flex; gap: 18px; font-size: 12px; color: var(--gris); margin-bottom: 8px; }
.leyenda i, .globo i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 6px; vertical-align: -1px; }
.muestra-1 { background: linear-gradient(180deg, var(--serie-1-luz), var(--serie-1)); }
.muestra-2 { background: linear-gradient(180deg, var(--serie-2-luz), var(--serie-2)); }
.guia { stroke: var(--linea); stroke-width: 1; }
:root[data-tema='oscuro'] .guia { stroke-dasharray: 3 5; }
.eje { font-size: 10px; fill: var(--gris); }
.eje-x { font-size: 12px; fill: var(--texto); font-weight: 500; }
.valor { font-size: 10.5px; font-weight: 700; }
.valor-1 { fill: var(--primario-texto); }
.valor-2 { fill: var(--gris); }
.cara { fill: #000; opacity: .14; pointer-events: none; }
.luz { fill: #fff; opacity: .45; pointer-events: none; }
.luz.oculta { display: none; }
.resalte { fill: var(--fila-activa); opacity: .7; }
.zona { fill: transparent; cursor: pointer; }
.grupo { transition: opacity .2s; }
.grupo.apagado { opacity: .45; }
.barra { transform-box: fill-box; transform-origin: bottom; animation: crecer .7s cubic-bezier(.2, .9, .3, 1.15) both; }
@keyframes crecer { from { transform: scaleY(0); } to { transform: scaleY(1); } }

.globo {
  position: absolute; transform: translate(-50%, -100%); pointer-events: none; z-index: 5;
  background: var(--superficie-alta); box-shadow: var(--sombra-flotante); border-radius: 10px; padding: 10px 12px;
  display: flex; flex-direction: column; gap: 4px; font-size: 12px; color: var(--texto); min-width: 170px;
  backdrop-filter: blur(8px);
}
:root[data-tema='oscuro'] .globo { background: rgba(19, 35, 33, 0.88); }
.globo strong { color: var(--titulo); font-size: 12.5px; margin-bottom: 2px; }
.globo span { display: flex; align-items: center; }
.globo b { margin-left: auto; padding-left: 12px; color: var(--titulo); font-variant-numeric: tabular-nums; }
.aparecer-enter-active, .aparecer-leave-active { transition: opacity .15s, transform .15s; }
.aparecer-enter-from, .aparecer-leave-to { opacity: 0; }
</style>
