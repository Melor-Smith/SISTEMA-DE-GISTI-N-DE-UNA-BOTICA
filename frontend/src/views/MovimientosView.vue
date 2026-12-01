<template>
  <div class="pagina">
    <div class="pagina-titulo">
      <div>
        <h1>{{ esAdministrador ? 'Movimientos y valorización' : 'Kárdex y movimientos' }}</h1>
        <p>Consulta la trazabilidad de tus existencias{{ esAdministrador ? ' y revisa tus precios' : '' }}.</p>
      </div>
    </div>

    <div class="barra-herramientas">
      <div class="crece selector">
        <input v-model="busqueda" class="control" placeholder="Buscar lote por producto, código o número…" @input="buscarConPausa" @focus="buscar" @blur="mostrarLotes = false" />
        <div v-if="mostrarLotes && lotes.length" class="resultados" @mousedown.prevent>
          <button v-for="l in lotes" :key="l.id_lote" type="button" @click="elegir(l)">
            <span class="codigo">{{ l.codigo_lote }}</span><span class="crece">{{ l.producto }}</span>
            <small>Stock {{ l.stock_actual }} · vence {{ fecha(l.fecha_vencimiento) }}</small>
          </button>
        </div>
      </div>
      <button class="boton boton-secundario" type="button" @click="abrir('BAJA')">+ Baja</button>
      <button v-if="esAdministrador" class="boton boton-secundario" type="button" @click="abrir('DEVOLUCION')">+ Devolución a Proveedor</button>
      <button class="boton" type="button" @click="abrir('AJUSTE')">+ Ajuste</button>
    </div>

    <Tarjeta :titulo="lote ? `Historial de movimientos · ${lote.codigo_lote}` : 'Historial de Movimientos por Lote'"
             :subtitulo="lote ? `${lote.producto} · vence ${fecha(lote.fecha_vencimiento)}` : 'Elige un lote para ver su kárdex'">
      <template v-if="kardex" #acciones><Insignia :texto="`Saldo actual: ${kardex.saldo_actual} und`" tipo="ok" /></template>
      <div v-if="kardex" class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>Fecha</th><th>Operación</th><th>Documento</th><th class="num">Entrada</th><th class="num">Salida</th><th class="num">Saldo</th><th>Responsable</th><th>Motivo</th></tr></thead>
          <tbody>
            <tr v-for="(m, i) in kardex.movimientos" :key="i">
              <td>{{ fecha(m.fecha, true) }}</td>
              <td><Insignia :texto="m.operacion" /></td>
              <td>{{ m.documento ?? '—' }}<small v-if="m.proveedor" class="texto-gris"><br />{{ m.proveedor }}</small></td>
              <td class="num texto-ok">{{ m.entrada || '—' }}</td>
              <td class="num texto-alerta">{{ m.salida || '—' }}</td>
              <td class="num"><strong>{{ m.saldo }}</strong></td>
              <td>{{ m.responsable }}</td>
              <td class="texto-gris">{{ m.motivo ?? '—' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </Tarjeta>

    <template v-if="esAdministrador">
      <div class="separador"></div>
      <Tarjeta titulo="Valorización de Inventario y Revisión de Precios" subtitulo="Margen sobre el precio de venta, con el costo promedio de cada producto">
        <template v-if="valorizacion" #acciones>
          <span class="texto-gris">Costo: <strong>{{ soles(valorizacion.totales.valor_costo) }}</strong></span>
          <span class="texto-gris">Venta: <strong>{{ soles(valorizacion.totales.valor_venta) }}</strong></span>
        </template>
        <div v-if="valorizacion" class="tabla-contenedor">
          <table class="tabla">
            <thead><tr><th>Producto</th><th class="num">Stock</th><th class="num">Costo Prom.</th><th class="num">Precio Venta</th><th class="num">Margen %</th><th class="num">Margen Obj.</th><th class="num">Precio mínimo</th><th class="num">Valor a costo</th><th>Revisión</th></tr></thead>
            <tbody>
              <tr v-for="p in valorizacion.productos" :key="p.codigo_producto">
                <td><span class="codigo">{{ p.codigo_producto }}</span> {{ p.nombre_producto }}</td>
                <td class="num">{{ p.stock_total }}</td>
                <td class="num">{{ soles(p.costo_promedio) }}</td>
                <td class="num">{{ soles(p.precio_venta) }}</td>
                <td class="num" :class="{ 'texto-alerta': p.revision_precio !== 'CORRECTO' }">{{ porcentaje(p.margen_pct) }}</td>
                <td class="num">{{ p.margen_objetivo_pct }} %</td>
                <td class="num">{{ soles(p.precio_minimo) }}</td>
                <td class="num">{{ soles(p.valor_costo) }}</td>
                <td><Insignia :texto="p.revision_precio" /></td>
              </tr>
            </tbody>
          </table>
        </div>
      </Tarjeta>
    </template>

    <Modal :abierto="form.abierto" :titulo="TITULOS[form.tipo]" @cerrar="form.abierto = false">
      <form id="form-movimiento" class="formulario" @submit.prevent="registrar">
        <template v-if="form.tipo === 'DEVOLUCION'">
          <div class="campo">
            <label>Recepción de origen</label>
            <select v-model="form.id_recepcion" class="control" required @change="cargarDevolvibles">
              <option :value="null" disabled>Seleccione la factura…</option>
              <option v-for="r in recepciones" :key="r.id_recepcion" :value="r.id_recepcion">{{ r.numero_documento }} · {{ r.proveedor }} · {{ fecha(r.fecha_recepcion) }}</option>
            </select>
          </div>
          <div class="campo">
            <label>Lote a devolver</label>
            <select v-model="form.id_lote" class="control" required>
              <option :value="null" disabled>Seleccione…</option>
              <option v-for="d in devolvibles" :key="d.id_lote" :value="d.id_lote" :disabled="d.maximo_devolvible <= 0">
                {{ d.codigo_lote }} · {{ d.producto }} (máx. {{ d.maximo_devolvible }})
              </option>
            </select>
          </div>
        </template>
        <template v-else>
          <div class="campo"><label>Lote</label><input class="control" :value="lote ? `${lote.codigo_lote} · ${lote.producto} (stock ${kardex?.saldo_actual ?? lote.stock_actual})` : 'Primero elige un lote arriba'" readonly /></div>
          <div v-if="form.tipo === 'AJUSTE'" class="campo">
            <label>Tipo de ajuste</label>
            <div class="segmentado">
              <button type="button" :class="{ activo: form.ajuste === 'ENTRADA' }" @click="form.ajuste = 'ENTRADA'">Entrada (+)</button>
              <button type="button" :class="{ activo: form.ajuste === 'SALIDA' }" @click="form.ajuste = 'SALIDA'">Salida (−)</button>
            </div>
          </div>
        </template>
        <div class="campo"><label>Cantidad (empaques)</label><input v-model.number="form.cantidad" class="control" type="number" min="1" required /></div>
        <div class="campo"><label>Motivo (obligatorio)</label><textarea v-model.trim="form.motivo" class="control" rows="2" maxlength="150" required></textarea></div>
      </form>
      <template #pie>
        <button class="boton boton-secundario" type="button" @click="form.abierto = false">Cancelar</button>
        <button class="boton" type="submit" form="form-movimiento" :disabled="form.tipo !== 'DEVOLUCION' && !lote">Registrar</button>
      </template>
    </Modal>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { lotesApi, movimientosApi, recepcionesApi, reportesApi } from '@/api';
import { useSesion } from '@/stores/sesion';
import { useNotificaciones } from '@/stores/notificaciones';
import { soles, porcentaje, fecha } from '@/utils/formato';
import Tarjeta from '@/components/ui/Tarjeta.vue';
import Insignia from '@/components/ui/Insignia.vue';
import Modal from '@/components/ui/Modal.vue';

const { esAdministrador } = useSesion();
const avisos = useNotificaciones();

const busqueda = ref('');
const lotes = ref([]);
const mostrarLotes = ref(false);
const lote = ref(null);
const kardex = ref(null);
const valorizacion = ref(null);

let pausa;
function buscarConPausa() {
  clearTimeout(pausa);
  pausa = setTimeout(buscar, 250);
}
let ultimaConsulta = 0;
async function buscar() {
  const consulta = ++ultimaConsulta;
  try {
    const encontrados = await lotesApi.buscar(busqueda.value || undefined);
    if (consulta !== ultimaConsulta) return; // llegó tarde: hay una búsqueda más reciente
    lotes.value = encontrados;
    mostrarLotes.value = true;
  } catch (e) {
    avisos.error(e);
  }
}
async function elegir(l) {
  lote.value = l;
  busqueda.value = `${l.codigo_lote} · ${l.producto}`;
  mostrarLotes.value = false;
  await cargarKardex();
}
async function cargarKardex() {
  try {
    kardex.value = await lotesApi.kardex(lote.value.codigo_lote);
  } catch (e) {
    kardex.value = null;
    avisos.error(e);
  }
}

// ---------- Movimientos: bajas y ajustes (ambos roles); devoluciones (solo administrador) ----------
const TITULOS = { BAJA: 'Registrar baja', DEVOLUCION: 'Devolución a proveedor', AJUSTE: 'Ajuste de inventario' };
const form = reactive({ abierto: false, tipo: 'BAJA', ajuste: 'SALIDA', id_lote: null, id_recepcion: null, cantidad: 1, motivo: '' });
const recepciones = ref([]);
const devolvibles = ref([]);

async function abrir(tipo) {
  Object.assign(form, { abierto: true, tipo, ajuste: 'SALIDA', id_lote: null, id_recepcion: null, cantidad: 1, motivo: '' });
  devolvibles.value = [];
  if (tipo === 'DEVOLUCION' && !recepciones.value.length) {
    try {
      recepciones.value = await recepcionesApi.listar();
    } catch (e) {
      avisos.error(e);
    }
  }
}
async function cargarDevolvibles() {
  try {
    devolvibles.value = await recepcionesApi.devolvibles(form.id_recepcion);
  } catch (e) {
    avisos.error(e);
  }
}
async function registrar() {
  const datos = form.tipo === 'DEVOLUCION'
    ? { id_lote: form.id_lote, tipo_movimiento: 'DEVOLUCION', id_recepcion: form.id_recepcion, cantidad: form.cantidad, motivo: form.motivo }
    : { id_lote: lote.value.id_lote, tipo_movimiento: form.tipo === 'AJUSTE' ? form.ajuste : 'BAJA', cantidad: form.cantidad, motivo: form.motivo };
  try {
    const r = await movimientosApi.registrar(datos);
    avisos.exito(`Movimiento registrado. Stock del lote ${r.lote.codigo_lote}: ${r.lote.stock_actual} und.`);
    form.abierto = false;
    const actual = lotes.value.find((l) => l.id_lote === r.lote.id_lote) ?? { ...r.lote, producto: lote.value?.producto ?? '' };
    await elegir({ ...actual, codigo_lote: r.lote.codigo_lote, fecha_vencimiento: r.lote.fecha_vencimiento });
    cargarValorizacion();
  } catch (e) {
    avisos.error(e);
  }
}

async function cargarValorizacion() {
  if (!esAdministrador.value) return;
  try {
    valorizacion.value = await reportesApi.valorizacion();
  } catch (e) {
    avisos.error(e);
  }
}

onMounted(async () => {
  await buscar();
  mostrarLotes.value = false;
  if (lotes.value.length) elegir(lotes.value[0]);
  cargarValorizacion();
});
</script>

<style scoped>
.selector { position: relative; }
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
</style>
