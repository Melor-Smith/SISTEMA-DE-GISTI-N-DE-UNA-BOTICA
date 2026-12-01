<template>
  <div class="pagina">
    <div class="pagina-titulo">
      <div>
        <h1>{{ esAdministrador ? 'Ventas' : 'Dispensación y ventas' }}</h1>
        <p>{{ esAdministrador ? 'Todas las ventas de la botica, con quién atendió cada una.' : 'Registra comprobantes y dispensa productos por lote.' }}</p>
      </div>
    </div>

    <p v-if="esAdministrador" class="aviso">
      <Icono nombre="info" :tamano="18" />Las ventas las registra el personal técnico con su propia cuenta: su nombre queda como quien atendió. Aquí puedes revisarlas y anularlas.
    </p>

    <!-- Registro de venta: solo el técnico -->
    <template v-if="!esAdministrador">
    <!-- Comprobante recién registrado -->
    <Tarjeta v-if="registrada" :titulo="`Venta registrada · ${registrada.numero_comprobante}`"
             :subtitulo="`${registrada.tipo_comprobante} · ${fecha(registrada.fecha_venta, true)} · Atendió: ${registrada.vendedor}`">
      <template #acciones>
        <Insignia :texto="registrada.estado" />
        <button class="boton" type="button" @click="nuevaVenta"><Icono nombre="mas" :tamano="18" /> Nueva venta</button>
      </template>
      <DetalleVenta :venta="registrada" />
    </Tarjeta>

    <template v-else>
      <Tarjeta titulo="Datos del Comprobante">
        <template #acciones><span class="texto-gris estado-label">Estado</span><Insignia texto="NUEVA" tipo="neutro" /></template>
        <div class="formulario formulario-3">
          <div class="campo">
            <label>Tipo comprobante</label>
            <div class="segmentado">
              <button v-for="t in ['FACTURA', 'BOLETA']" :key="t" type="button" :class="{ activo: venta.tipo_comprobante === t }" @click="cambiarTipo(t)">{{ t }}</button>
            </div>
          </div>
          <div class="campo"><label>N° Comprobante</label><input v-model.trim="venta.numero_comprobante" class="control" maxlength="13" /></div>
          <div class="campo">
            <label>{{ venta.tipo_comprobante === 'FACTURA' ? 'RUC del cliente (obligatorio)' : 'DNI del cliente (opcional)' }}</label>
            <input v-model.trim="venta.documento_cliente" class="control" :maxlength="venta.tipo_comprobante === 'FACTURA' ? 11 : 8"
                   :placeholder="venta.tipo_comprobante === 'FACTURA' ? '11 dígitos (10, 15, 17 o 20…)' : '8 dígitos'" inputmode="numeric" />
          </div>
          <div class="campo" style="grid-column: span 3"><label>Atiende</label><input class="control" :value="`${usuario.nombre} - ${usuario.cargo}`" readonly /></div>
        </div>
      </Tarjeta>

      <div class="separador"></div>

      <Tarjeta titulo="Detalle de Productos por Lote" subtitulo="El precio y la promoción los aplica la base de datos al guardar">
        <div class="buscador" @click.stop>
          <input v-model="busqueda" class="control" placeholder="Buscar producto o código de lote…" @input="buscarConPausa" @focus="buscar" />
          <Icono nombre="buscar" :tamano="18" />
          <div v-if="resultados.length && mostrarResultados" class="resultados">
            <button v-for="l in resultados" :key="l.id_lote" type="button" @mousedown.prevent="agregar(l)">
              <span class="codigo">{{ l.codigo_lote }}</span>
              <span class="crece">{{ l.producto }}</span>
              <small>Vence {{ fecha(l.fecha_vencimiento) }} · Stock {{ l.stock_actual }}</small>
              <Insignia v-if="l.sugerido" texto="Vence primero" tipo="ok" />
              <strong>{{ soles(l.precio_lista) }}</strong>
            </button>
          </div>
        </div>

        <div class="tabla-contenedor">
          <table class="tabla">
            <thead>
              <tr><th>Código Lote</th><th>Producto</th><th>Vencimiento</th><th class="num">Stock Disp.</th>
                <th>Cantidad</th><th class="num">Precio lista</th><th>Descuento manual</th><th class="num">Subtotal</th><th></th></tr>
            </thead>
            <tbody>
              <tr v-if="!venta.lineas.length"><td colspan="9" class="texto-gris">Busca un producto y agrégalo a la venta.</td></tr>
              <tr v-for="(l, i) in venta.lineas" :key="l.id_lote">
                <td class="codigo">{{ l.codigo_lote }}</td>
                <td>{{ l.producto }}</td>
                <td>{{ fecha(l.fecha_vencimiento) }}</td>
                <td class="num">{{ l.stock_actual }}</td>
                <td><input v-model.number="l.cantidad" class="control control-chico cantidad" type="number" min="1" :max="l.stock_actual" /></td>
                <td class="num">{{ soles(l.precio_lista) }}</td>
                <td><input v-model.number="l.precio_manual" class="control control-chico precio" type="number" step="0.01" min="0.01" placeholder="—" /></td>
                <td class="num">{{ soles(subtotal(l)) }}</td>
                <td><button class="boton boton-texto boton-chico" type="button" aria-label="Quitar" @click="venta.lineas.splice(i, 1)"><Icono nombre="basura" :tamano="16" /></button></td>
              </tr>
            </tbody>
          </table>
        </div>
        <p class="aviso"><Icono nombre="info" :tamano="18" />Control automático: la base bloquea lotes vencidos, salidas mayores al stock y descuentos por debajo del costo. Las promociones vigentes se aplican solas.</p>
      </Tarjeta>

      <div class="pie-venta">
        <div>
          <span class="texto-gris">Total estimado (antes de promociones)</span>
          <strong>{{ soles(totalEstimado) }}</strong>
        </div>
        <button class="boton boton-grande" type="button" :disabled="!venta.lineas.length || guardando" @click="registrar">
          {{ guardando ? 'Registrando…' : 'Registrar Venta' }}
        </button>
      </div>
    </template>
    </template>

    <div class="separador"></div>

    <Tarjeta :titulo="esAdministrador ? 'Ventas recientes' : 'Mis ventas de hoy'"
             :subtitulo="esAdministrador ? 'Todas las ventas (últimas 200)' : 'Solo ves las ventas que registraste hoy'">
      <template v-if="esAdministrador" #acciones>
        <label class="texto-gris filtro-fecha">Desde <input v-model="filtroDesde" class="control control-chico" type="date" @change="cargarVentas" /></label>
        <label class="texto-gris filtro-fecha">Hasta <input v-model="filtroHasta" class="control control-chico" type="date" @change="cargarVentas" /></label>
      </template>
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>Fecha</th><th>Comprobante</th><th>Cliente</th><th>Atendió</th><th class="num">Líneas</th><th class="num">Total</th><th>Estado</th><th></th></tr></thead>
          <tbody>
            <tr v-for="v in ventas" :key="v.id_venta">
              <td>{{ fecha(v.fecha_venta, true) }}</td>
              <td class="codigo">{{ v.numero_comprobante }}</td>
              <td>{{ v.documento_cliente ?? '—' }}</td>
              <td>{{ v.vendedor }}</td>
              <td class="num">{{ v.lineas }}</td>
              <td class="num">{{ soles(v.total) }}</td>
              <td><Insignia :texto="v.estado" /></td>
              <td class="acciones">
                <button class="boton boton-texto boton-chico" type="button" @click="verDetalle(v.id_venta)">Ver</button>
                <button v-if="esAdministrador && v.estado === 'EMITIDA'" class="boton boton-peligro boton-chico" type="button" @click="abrirAnular(v)">Anular</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </Tarjeta>

    <Modal :abierto="!!detalle" :titulo="`Venta ${detalle?.numero_comprobante ?? ''}`" ancho="820px" @cerrar="detalle = null">
      <template v-if="detalle">
        <p class="texto-gris resumen">{{ detalle.tipo_comprobante }} · {{ fecha(detalle.fecha_venta, true) }} · {{ detalle.vendedor }}
          · <Insignia :texto="detalle.estado" /></p>
        <p v-if="detalle.estado === 'ANULADA'" class="aviso aviso-error">Anulada por {{ detalle.anulado_por }} el {{ fecha(detalle.fecha_anulacion, true) }}: {{ detalle.motivo_anulacion }}</p>
        <DetalleVenta :venta="detalle" />
      </template>
    </Modal>

    <Modal :abierto="!!anulando" titulo="Anular venta" @cerrar="anulando = null">
      <p>Vas a anular <strong>{{ anulando?.numero_comprobante }}</strong> por {{ soles(anulando?.total) }}. Las unidades vuelven a sus lotes. Solo se puede anular en un mes abierto.</p>
      <div class="campo"><label>Motivo (obligatorio)</label><textarea v-model.trim="motivo" class="control" rows="3" maxlength="150"></textarea></div>
      <template #pie>
        <button class="boton boton-secundario" type="button" @click="anulando = null">Cancelar</button>
        <button class="boton boton-peligro" type="button" :disabled="!motivo" @click="anular">Anular venta</button>
      </template>
    </Modal>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { lotesApi, ventasApi } from '@/api';
import { useSesion } from '@/stores/sesion';
import { useNotificaciones } from '@/stores/notificaciones';
import { soles, fecha } from '@/utils/formato';
import Tarjeta from '@/components/ui/Tarjeta.vue';
import Insignia from '@/components/ui/Insignia.vue';
import Icono from '@/components/ui/Icono.vue';
import Modal from '@/components/ui/Modal.vue';
import DetalleVenta from '@/components/ventas/DetalleVenta.vue';

const { estado, esAdministrador } = useSesion();
const usuario = computed(() => estado.usuario);
const avisos = useNotificaciones();

const venta = reactive({ tipo_comprobante: 'BOLETA', numero_comprobante: '', documento_cliente: '', lineas: [] });
const registrada = ref(null);
const guardando = ref(false);

// ---------- Búsqueda de lotes vendibles ----------
const busqueda = ref('');
const resultados = ref([]);
const mostrarResultados = ref(false);
let pausa;
function buscarConPausa() {
  clearTimeout(pausa);
  pausa = setTimeout(buscar, 250);
}
let ultimaConsulta = 0;
async function buscar() {
  const consulta = ++ultimaConsulta;
  try {
    const encontrados = await lotesApi.vendibles(busqueda.value || undefined);
    if (consulta !== ultimaConsulta) return; // llegó tarde: hay una búsqueda más reciente
    resultados.value = encontrados;
    mostrarResultados.value = true;
  } catch (e) {
    avisos.error(e);
  }
}
const ocultarResultados = () => { mostrarResultados.value = false; };
onMounted(() => document.addEventListener('click', ocultarResultados));
onBeforeUnmount(() => document.removeEventListener('click', ocultarResultados));

function agregar(l) {
  const existente = venta.lineas.find((x) => x.id_lote === l.id_lote);
  if (existente) existente.cantidad += 1;
  else venta.lineas.push({ ...l, cantidad: 1, precio_manual: null });
  mostrarResultados.value = false;
  busqueda.value = '';
}

const subtotal = (l) => (Number(l.cantidad) || 0) * (l.precio_manual || l.precio_lista);
const totalEstimado = computed(() => venta.lineas.reduce((s, l) => s + subtotal(l), 0));

async function cambiarTipo(tipo) {
  venta.tipo_comprobante = tipo;
  venta.documento_cliente = '';
  try {
    venta.numero_comprobante = (await ventasApi.siguienteNumero(tipo)).numero_comprobante;
  } catch (e) {
    avisos.error(e);
  }
}

async function registrar() {
  guardando.value = true;
  try {
    registrada.value = await ventasApi.registrar({
      tipo_comprobante: venta.tipo_comprobante,
      numero_comprobante: venta.numero_comprobante,
      documento_cliente: venta.documento_cliente || null,
      // precio_unitario solo si el vendedor escribió un descuento manual
      lineas: venta.lineas.map((l) => ({ id_lote: l.id_lote, cantidad: l.cantidad, ...(l.precio_manual ? { precio_unitario: l.precio_manual } : {}) })),
    });
    avisos.exito(`Venta ${registrada.value.numero_comprobante} registrada por ${soles(registrada.value.total)}.`);
    cargarVentas();
  } catch (e) {
    avisos.error(e.linea ? `Línea ${e.linea}: ${e.message}` : e.message);
  } finally {
    guardando.value = false;
  }
}

function nuevaVenta() {
  registrada.value = null;
  venta.lineas = [];
  venta.documento_cliente = '';
  cambiarTipo(venta.tipo_comprobante);
}

// ---------- Ventas recientes ----------
const ventas = ref([]);
const filtroDesde = ref('');
const filtroHasta = ref('');
const detalle = ref(null);
const anulando = ref(null);
const motivo = ref('');

async function cargarVentas() {
  try {
    ventas.value = await ventasApi.listar({ desde: filtroDesde.value || undefined, hasta: filtroHasta.value || undefined });
  } catch (e) {
    avisos.error(e);
  }
}
async function verDetalle(id) {
  try {
    detalle.value = await ventasApi.detalle(id);
  } catch (e) {
    avisos.error(e);
  }
}
function abrirAnular(v) {
  anulando.value = v;
  motivo.value = '';
}
async function anular() {
  try {
    await ventasApi.anular(anulando.value.id_venta, motivo.value);
    avisos.exito(`Venta ${anulando.value.numero_comprobante} anulada. Las unidades volvieron a sus lotes.`);
    anulando.value = null;
    cargarVentas();
  } catch (e) {
    avisos.error(e);
  }
}

onMounted(() => {
  if (!esAdministrador.value) cambiarTipo('BOLETA');
  cargarVentas();
});
</script>

<style scoped>
.estado-label { font-size: 12px; }
.buscador { position: relative; margin-bottom: 14px; }
.buscador > svg { position: absolute; right: 12px; top: 12px; color: var(--gris); }
.resultados {
  position: absolute; z-index: 10; left: 0; right: 0; top: 46px; background: var(--superficie-alta); border-radius: 10px;
  box-shadow: var(--sombra-flotante); max-height: 320px; overflow-y: auto; padding: 6px;
}
.resultados button {
  width: 100%; display: flex; align-items: center; gap: 12px; border: 0; background: transparent; padding: 10px; border-radius: 8px;
  cursor: pointer; text-align: left; font-size: 13.5px; color: var(--titulo);
}
.resultados button:hover { background: var(--fila-activa); }
.resultados .crece { flex: 1; }
.resultados small { color: var(--gris); }
.cantidad { width: 80px; }
.precio { width: 110px; }
.pie-venta {
  margin-top: 20px; background: var(--superficie); border-radius: var(--radio); box-shadow: var(--sombra); padding: 18px 22px;
  display: flex; justify-content: space-between; align-items: center; gap: 16px;
}
.pie-venta div { display: flex; flex-direction: column; gap: 4px; font-size: 12.5px; }
.pie-venta strong { font-size: 28px; color: var(--titulo); }
.boton-grande { padding: 14px 34px; font-size: 15px; }
.acciones { display: flex; gap: 6px; }
.filtro-fecha { display: flex; align-items: center; gap: 6px; font-size: 12.5px; }
.filtro-fecha .control { width: 150px; }
.resumen { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
</style>
