<template>
  <div class="pagina">
    <div class="pagina-titulo">
      <div>
        <h1>Reportes de ganancias</h1>
        <p>Analiza los ingresos, costos y la rentabilidad de tu botica.</p>
      </div>
    </div>

    <div class="barra-herramientas">
      <select v-model.number="anio" class="control anio" @change="cargarMensual">
        <option v-for="a in anios" :key="a" :value="a">Año: {{ a }}</option>
      </select>
      <div class="crece"></div>
      <button class="boton boton-secundario" type="button" @click="exportar"><Icono nombre="descargar" :tamano="18" /> Exportar a Excel (CSV)</button>
      <button class="boton" type="button" @click="abrirCierre">Cerrar mes</button>
    </div>

    <div class="rejilla rejilla-4">
      <Kpi etiqueta="Ingresos Totales" icono="tendencia" :valor="soles(resumenAnio?.ingresos ?? 0)" :detalle="`Descuentos: ${soles(resumenAnio?.descuentos ?? 0)}`"
           :tendencia="tendenciaMensual(mensual, 'ingresos')" />
      <Kpi etiqueta="Costo de Ventas" icono="billetera" :valor="soles(resumenAnio?.costo_ventas ?? 0)" :detalle="`${resumenAnio?.comprobantes ?? 0} comprobantes`" />
      <Kpi etiqueta="Ganancia Neta" icono="objetivo" :valor="soles(resumenAnio?.ganancia ?? 0)" destacado
           :detalle="`${resumenAnio?.meses_cerrados ?? 0} meses cerrados · ${resumenAnio?.meses_abiertos ?? 0} abiertos`"
           :tendencia="tendenciaMensual(mensual, 'ganancia')" />
      <Kpi etiqueta="Margen Real" icono="porcentaje" :valor="porcentaje(resumenAnio?.margen_pct ?? 0)" destacado
           :tendencia="tendenciaMensual(mensual, 'margen_pct', true)" />
    </div>

    <div class="separador"></div>

    <div class="rejilla graficos">
      <Tarjeta titulo="Evolución de Ingresos y Ganancias" :subtitulo="`Por mes · ${anio}`">
        <GraficoBarras :grupos="gruposMes" :series="SERIES" titulo="Evolución mensual" />
      </Tarjeta>
      <Tarjeta titulo="Comparativo Anual" subtitulo="Solo años con ventas registradas">
        <GraficoBarras :grupos="gruposAnio" :series="SERIES" titulo="Comparativo anual" />
      </Tarjeta>
    </div>

    <div class="separador"></div>

    <Tarjeta :titulo="TITULOS[pestana]">
      <template #acciones>
        <div class="segmentado">
          <button v-for="(t, clave) in PESTANAS" :key="clave" type="button" :class="{ activo: pestana === clave }" @click="cambiarPestana(clave)">{{ t }}</button>
        </div>
      </template>

      <div class="tabla-contenedor">
        <table v-if="pestana === 'mensual'" class="tabla">
          <thead><tr><th>Periodo</th><th>Estado</th><th class="num">Comprobantes</th><th class="num">Ingresos</th><th class="num">Descuentos</th><th class="num">Costo de Ventas</th><th class="num">Ganancia</th><th class="num">Margen %</th></tr></thead>
          <tbody>
            <tr v-for="m in mensual" :key="`${m.anio}-${m.mes}`">
              <td>{{ m.anio }}-{{ String(m.mes).padStart(2, '0') }} ({{ MESES[m.mes - 1] }})</td>
              <td><Insignia :texto="m.estado" /></td>
              <td class="num">{{ m.comprobantes }}</td>
              <td class="num">{{ soles(m.ingresos) }}</td>
              <td class="num">{{ soles(m.descuentos) }}</td>
              <td class="num">{{ soles(m.costo_ventas) }}</td>
              <td class="num texto-ok">{{ soles(m.ganancia) }}</td>
              <td class="num">{{ porcentaje(m.margen_pct) }}</td>
            </tr>
          </tbody>
        </table>

        <table v-else-if="pestana === 'anual'" class="tabla">
          <thead><tr><th>Año</th><th class="num">Meses cerrados</th><th class="num">Comprobantes</th><th class="num">Ingresos</th><th class="num">Descuentos</th><th class="num">Costo</th><th class="num">Ganancia</th><th class="num">Margen %</th></tr></thead>
          <tbody>
            <tr v-for="a in anual" :key="a.anio">
              <td>{{ a.anio }}</td><td class="num">{{ a.meses_cerrados }}</td><td class="num">{{ a.comprobantes }}</td>
              <td class="num">{{ soles(a.ingresos) }}</td><td class="num">{{ soles(a.descuentos) }}</td><td class="num">{{ soles(a.costo_ventas) }}</td>
              <td class="num texto-ok">{{ soles(a.ganancia) }}</td><td class="num">{{ porcentaje(a.margen_pct) }}</td>
            </tr>
          </tbody>
        </table>

        <table v-else-if="pestana === 'productos'" class="tabla">
          <thead><tr><th>Producto</th><th class="num">Empaques</th><th class="num">Ingresos</th><th class="num">Descuentos</th><th class="num">Costo</th><th class="num">Ganancia</th><th class="num">Margen %</th></tr></thead>
          <tbody>
            <tr v-for="p in productos" :key="p.codigo_producto">
              <td><span class="codigo">{{ p.codigo_producto }}</span> {{ p.nombre_producto }}</td>
              <td class="num">{{ p.empaques }}</td><td class="num">{{ soles(p.ingresos) }}</td><td class="num">{{ soles(p.descuentos) }}</td>
              <td class="num">{{ soles(p.costo_ventas) }}</td><td class="num texto-ok">{{ soles(p.ganancia) }}</td><td class="num">{{ porcentaje(p.margen_pct) }}</td>
            </tr>
          </tbody>
        </table>

        <table v-else-if="pestana === 'promociones'" class="tabla">
          <thead><tr><th>Promoción</th><th>Vigencia</th><th class="num">Líneas</th><th class="num">Empaques</th><th class="num">Ingresos</th><th class="num">Descuento otorgado</th><th class="num">Ganancia</th></tr></thead>
          <tbody>
            <tr v-for="p in promociones" :key="p.promocion + p.fecha_inicio">
              <td>{{ p.promocion }}</td><td>{{ fecha(p.fecha_inicio) }} – {{ fecha(p.fecha_fin) }}</td>
              <td class="num">{{ p.lineas_vendidas }}</td><td class="num">{{ p.empaques }}</td><td class="num">{{ soles(p.ingresos) }}</td>
              <td class="num texto-alerta">{{ soles(p.descuento_otorgado) }}</td><td class="num texto-ok">{{ soles(p.ganancia) }}</td>
            </tr>
          </tbody>
        </table>

        <table v-else-if="pestana === 'precios'" class="tabla">
          <thead><tr><th>Fecha</th><th>Producto</th><th class="num">Precio anterior</th><th class="num">Precio nuevo</th><th class="num">Costo vigente</th><th>Origen</th><th>Responsable</th></tr></thead>
          <tbody>
            <tr v-for="(h, i) in historial" :key="i">
              <td>{{ fecha(h.fecha_cambio, true) }}</td><td><span class="codigo">{{ h.codigo_producto }}</span> {{ h.nombre_producto }}</td>
              <td class="num">{{ soles(h.precio_anterior) }}</td><td class="num">{{ soles(h.precio_nuevo) }}</td><td class="num">{{ soles(h.costo_promedio) }}</td>
              <td><Insignia :texto="h.origen" /></td><td>{{ h.responsable ?? 'Base de datos' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </Tarjeta>

    <Modal :abierto="cierre.abierto" titulo="Cerrar mes" @cerrar="cierre.abierto = false">
      <div class="formulario formulario-2">
        <div class="campo"><label>Año</label><input v-model.number="cierre.anio" class="control" type="number" @change="vistaPrevia" /></div>
        <div class="campo"><label>Mes</label>
          <select v-model.number="cierre.mes" class="control" @change="vistaPrevia">
            <option v-for="(m, i) in MESES_LARGOS" :key="m" :value="i + 1">{{ m }}</option>
          </select></div>
      </div>
      <div v-if="cierre.previa" class="previa">
        <p><Insignia :texto="cierre.previa.estado" /> {{ cierre.previa.comprobantes }} comprobantes</p>
        <p>Ingresos: <strong>{{ soles(cierre.previa.ingresos) }}</strong> · Ganancia: <strong class="texto-ok">{{ soles(cierre.previa.ganancia) }}</strong></p>
      </div>
      <p class="aviso aviso-alerta"><Icono nombre="alerta" :tamano="18" />El cierre no se puede deshacer: el mes queda fijo y ya no admite ventas nuevas ni anulaciones. Solo se cierra un mes que ya terminó.</p>
      <template #pie>
        <button class="boton boton-secundario" type="button" @click="cierre.abierto = false">Cancelar</button>
        <button class="boton" type="button" :disabled="cierre.previa?.estado === 'CERRADO'" @click="cerrarMes">Confirmar cierre</button>
      </template>
    </Modal>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { reportesApi } from '@/api';
import { useNotificaciones } from '@/stores/notificaciones';
import { soles, porcentaje, fecha, MESES, MESES_LARGOS, descargarCsv, tendenciaMensual } from '@/utils/formato';
import Tarjeta from '@/components/ui/Tarjeta.vue';
import Insignia from '@/components/ui/Insignia.vue';
import Icono from '@/components/ui/Icono.vue';
import Kpi from '@/components/ui/Kpi.vue';
import Modal from '@/components/ui/Modal.vue';
import GraficoBarras from '@/components/ui/GraficoBarras.vue';

const avisos = useNotificaciones();
const SERIES = [
  { campo: 'ingresos', nombre: 'Ingresos' },
  { campo: 'ganancia', nombre: 'Ganancias' },
];
const capitalizar = (t) => t[0].toUpperCase() + t.slice(1);
const PESTANAS = { mensual: 'Mensual', anual: 'Anual', productos: 'Por producto', promociones: 'Por promoción', precios: 'Historial de precios' };
const TITULOS = computed(() => ({
  mensual: `Detalle de Ganancias por Mes - ${anio.value}`, anual: 'Ganancias por Año', productos: 'Ganancias por Producto',
  promociones: 'Resultado de cada Promoción', precios: 'Historial de Precios',
}));

const anio = ref(new Date().getFullYear());
const anual = ref([]);
const mensual = ref([]);
const productos = ref([]);
const promociones = ref([]);
const historial = ref([]);
const pestana = ref('mensual');

const anios = computed(() => {
  const lista = anual.value.map((a) => a.anio);
  return lista.includes(anio.value) ? lista : [...lista, anio.value].sort();
});
const resumenAnio = computed(() => anual.value.find((a) => a.anio === anio.value));
const gruposMes = computed(() => mensual.value.map((m) => ({
  etiqueta: MESES[m.mes - 1], titulo: `${capitalizar(MESES_LARGOS[m.mes - 1])} ${m.anio} · ${m.estado}`, datos: m,
})));
const gruposAnio = computed(() => anual.value.map((a) => ({ etiqueta: String(a.anio), titulo: `Año ${a.anio}`, datos: a })));

async function cargarMensual() {
  try {
    mensual.value = await reportesApi.mensual(anio.value);
  } catch (e) {
    avisos.error(e);
  }
}

async function cambiarPestana(clave) {
  pestana.value = clave;
  try {
    if (clave === 'productos' && !productos.value.length) productos.value = await reportesApi.productos();
    if (clave === 'promociones' && !promociones.value.length) promociones.value = await reportesApi.promociones();
    if (clave === 'precios' && !historial.value.length) historial.value = await reportesApi.historialPrecios();
  } catch (e) {
    avisos.error(e);
  }
}

function exportar() {
  const conf = {
    mensual: [mensual.value, [['anio', 'Año'], ['mes', 'Mes'], ['estado', 'Estado'], ['comprobantes', 'Comprobantes'], ['ingresos', 'Ingresos'], ['descuentos', 'Descuentos'], ['costo_ventas', 'Costo de ventas'], ['ganancia', 'Ganancia'], ['margen_pct', 'Margen %']]],
    anual: [anual.value, [['anio', 'Año'], ['comprobantes', 'Comprobantes'], ['ingresos', 'Ingresos'], ['costo_ventas', 'Costo'], ['ganancia', 'Ganancia'], ['margen_pct', 'Margen %']]],
    productos: [productos.value, [['codigo_producto', 'Código'], ['nombre_producto', 'Producto'], ['empaques', 'Empaques'], ['ingresos', 'Ingresos'], ['costo_ventas', 'Costo'], ['ganancia', 'Ganancia'], ['margen_pct', 'Margen %']]],
    promociones: [promociones.value, [['promocion', 'Promoción'], ['fecha_inicio', 'Inicio'], ['fecha_fin', 'Fin'], ['empaques', 'Empaques'], ['ingresos', 'Ingresos'], ['descuento_otorgado', 'Descuento'], ['ganancia', 'Ganancia']]],
    precios: [historial.value, [['fecha_cambio', 'Fecha'], ['codigo_producto', 'Código'], ['precio_anterior', 'Anterior'], ['precio_nuevo', 'Nuevo'], ['origen', 'Origen'], ['responsable', 'Responsable']]],
  }[pestana.value];
  descargarCsv(`botica-brisas-${pestana.value}-${anio.value}`, conf[0], conf[1].map(([campo, titulo]) => ({ campo, titulo })));
}

// ---------- Cierre de mes ----------
const cierre = reactive({ abierto: false, anio: 0, mes: 1, previa: null });

function abrirCierre() {
  const hoy = new Date();
  const anterior = new Date(hoy.getFullYear(), hoy.getMonth() - 1, 1);
  Object.assign(cierre, { abierto: true, anio: anterior.getFullYear(), mes: anterior.getMonth() + 1, previa: null });
  vistaPrevia();
}
async function vistaPrevia() {
  try {
    cierre.previa = await reportesApi.vistaPreviaCierre(cierre.anio, cierre.mes);
  } catch (e) {
    avisos.error(e);
  }
}
async function cerrarMes() {
  try {
    const r = await reportesApi.cerrarMes(cierre.anio, cierre.mes);
    avisos.exito(`Mes ${MESES_LARGOS[r.mes - 1]} ${r.anio} cerrado con ${soles(r.ganancia)} de ganancia.`);
    cierre.abierto = false;
    anual.value = await reportesApi.anual();
    await cargarMensual();
  } catch (e) {
    avisos.error(e);
  }
}

onMounted(async () => {
  try {
    anual.value = await reportesApi.anual();
  } catch (e) {
    avisos.error(e);
  }
  await cargarMensual();
});
</script>

<style scoped>
.anio { width: 160px; }
.graficos { grid-template-columns: 3fr 2fr; }
.previa { background: var(--cabecera-tabla); border-radius: 10px; padding: 12px 14px; margin: 14px 0; font-size: 14px; }
.previa p { margin: 4px 0; }
@media (max-width: 1100px) { .graficos { grid-template-columns: 1fr; } }
</style>
