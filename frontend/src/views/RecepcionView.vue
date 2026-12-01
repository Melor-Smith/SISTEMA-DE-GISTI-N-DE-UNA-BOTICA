<template>
  <div class="pagina">
    <div class="pagina-titulo">
      <div>
        <h1>Recepción de mercadería</h1>
        <p>Registra lo que llega del proveedor: los lotes se incorporan al stock al guardar.</p>
      </div>
    </div>

    <Tarjeta v-if="registrada" :titulo="`Recepción registrada · ${registrada.numero_documento}`"
             :subtitulo="`${registrada.proveedor} · ${fecha(registrada.fecha_recepcion)} · Responsable: ${registrada.responsable}`">
      <template #acciones><button class="boton" type="button" @click="nueva"><Icono nombre="mas" :tamano="18" /> Nueva recepción</button></template>
      <div v-for="a in registrada.avisos_precio" :key="a.codigo_producto" class="aviso aviso-alerta aviso-precio">
        <Icono nombre="alerta" :tamano="18" /> {{ a.mensaje }}
      </div>
      <TablaLineasRecepcion :lineas="registrada.lineas" />
      <p class="total">Total compra <strong>{{ soles(registrada.total) }}</strong></p>
    </Tarjeta>

    <template v-else>
      <Tarjeta titulo="Datos de la Recepción">
        <div class="formulario formulario-4">
          <div class="campo">
            <label>Proveedor <button class="enlace-nuevo" type="button" @click="abrirProveedor">+ Nuevo</button></label>
            <select v-model="recepcion.id_proveedor" class="control" required>
              <option :value="null" disabled>Seleccione…</option>
              <option v-for="p in catalogo.proveedores" :key="p.id_proveedor" :value="p.id_proveedor">{{ p.ruc }} - {{ p.razon_social }}</option>
            </select>
          </div>
          <div class="campo"><label>N° Documento</label><input v-model.trim="recepcion.numero_documento" class="control" placeholder="F001-004512" maxlength="20" /></div>
          <div class="campo"><label>Fecha de recepción</label><input v-model="recepcion.fecha_recepcion" class="control" type="date" /></div>
          <div class="campo"><label>Responsable</label><input class="control" :value="usuario.nombre" readonly /></div>
        </div>
      </Tarjeta>

      <div class="separador"></div>

      <Tarjeta titulo="Detalle de Lotes Recibidos">
        <template #acciones><Insignia :texto="`${recepcion.lineas.length} lotes`" tipo="ok" /></template>

        <div class="agregar">
          <div class="campo producto">
            <label>Producto</label>
            <select v-model="nuevaLinea.id_producto" class="control" @change="cargarLotes">
              <option :value="null" disabled>Seleccione…</option>
              <option v-for="p in productos" :key="p.id_producto" :value="p.id_producto">{{ p.codigo_producto }} · {{ p.nombre_producto }} {{ p.concentracion ?? '' }}</option>
            </select>
          </div>
          <div class="campo">
            <label>Lote</label>
            <select v-model="nuevaLinea.id_lote" class="control" :disabled="!nuevaLinea.id_producto">
              <option :value="'nuevo'">+ Nuevo lote</option>
              <option v-for="l in lotesProducto" :key="l.id_lote" :value="l.id_lote">{{ l.numero_lote }} (vence {{ fecha(l.fecha_vencimiento) }})</option>
            </select>
          </div>
          <template v-if="nuevaLinea.id_lote === 'nuevo'">
            <div class="campo"><label>N° de lote</label><input v-model.trim="nuevaLinea.numero_lote" class="control" maxlength="20" /></div>
            <div class="campo"><label>Vencimiento</label><input v-model="nuevaLinea.fecha_vencimiento" class="control" type="date" /></div>
          </template>
          <div class="campo chico"><label>Cantidad</label><input v-model.number="nuevaLinea.cantidad_recibida" class="control" type="number" min="1" /></div>
          <div class="campo chico"><label>Costo unitario</label><input v-model.number="nuevaLinea.costo_unitario" class="control" type="number" step="0.01" min="0.01" /></div>
          <button class="boton boton-secundario" type="button" :disabled="!lineaValida" @click="agregarLinea"><Icono nombre="mas" :tamano="18" /> Agregar</button>
        </div>

        <div class="tabla-contenedor">
          <table class="tabla">
            <thead><tr><th>Código Lote</th><th>Producto</th><th>Vencimiento</th><th class="num">Cantidad</th><th class="num">Costo Unitario</th><th class="num">Subtotal</th><th></th></tr></thead>
            <tbody>
              <tr v-if="!recepcion.lineas.length"><td colspan="7" class="texto-gris">Agrega los lotes que llegaron en la factura.</td></tr>
              <tr v-for="(l, i) in recepcion.lineas" :key="i">
                <td class="codigo">{{ l.codigo_lote }} <Insignia v-if="l.esNuevo" texto="Nuevo" tipo="ok" /></td>
                <td>{{ l.producto }}</td>
                <td>{{ fecha(l.fecha_vencimiento) }}</td>
                <td class="num">{{ l.cantidad_recibida }}</td>
                <td class="num">{{ soles(l.costo_unitario) }}</td>
                <td class="num">{{ soles(l.cantidad_recibida * l.costo_unitario) }}</td>
                <td><button class="boton boton-texto boton-chico" type="button" aria-label="Quitar" @click="recepcion.lineas.splice(i, 1)"><Icono nombre="basura" :tamano="16" /></button></td>
              </tr>
            </tbody>
          </table>
        </div>
      </Tarjeta>

      <div class="pie-recepcion">
        <p class="aviso"><Icono nombre="info" :tamano="18" />Los lotes se incorporarán al stock al guardar. Si el costo sube, la base recalcula el costo promedio y, si hace falta, sube el precio de venta.</p>
        <div class="total-pie"><span class="texto-gris">Total compra</span><strong>{{ soles(total) }}</strong></div>
        <button class="boton boton-grande" type="button" :disabled="!puedeGuardar || guardando" @click="guardar">{{ guardando ? 'Guardando…' : 'Guardar Recepción' }}</button>
      </div>
    </template>

    <div class="separador"></div>

    <Tarjeta titulo="Recepciones recientes">
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>Fecha</th><th>Documento</th><th>Proveedor</th><th>Responsable</th><th class="num">Lotes</th><th class="num">Total</th><th></th></tr></thead>
          <tbody>
            <tr v-for="r in recepciones" :key="r.id_recepcion">
              <td>{{ fecha(r.fecha_recepcion) }}</td>
              <td class="codigo">{{ r.numero_documento }}</td>
              <td>{{ r.proveedor }}</td>
              <td>{{ r.responsable }}</td>
              <td class="num">{{ r.lineas }}</td>
              <td class="num">{{ soles(r.total) }}</td>
              <td><button class="boton boton-texto boton-chico" type="button" @click="verDetalle(r.id_recepcion)">Ver</button></td>
            </tr>
          </tbody>
        </table>
      </div>
    </Tarjeta>

    <Modal :abierto="proveedor.abierto" titulo="Nuevo proveedor" @cerrar="proveedor.abierto = false">
      <form id="form-proveedor" class="formulario" @submit.prevent="guardarProveedor">
        <div class="campo"><label>RUC</label><input v-model.trim="proveedor.ruc" class="control" maxlength="11" inputmode="numeric" required />
          <span class="ayuda">11 dígitos · debe iniciar con 10, 15, 17 o 20.</span></div>
        <div class="campo"><label>Razón social</label><input v-model.trim="proveedor.razon_social" class="control" maxlength="100" required /></div>
      </form>
      <template #pie>
        <button class="boton boton-secundario" type="button" @click="proveedor.abierto = false">Cancelar</button>
        <button class="boton" type="submit" form="form-proveedor">Guardar proveedor</button>
      </template>
    </Modal>

    <Modal :abierto="!!detalle" :titulo="`Recepción ${detalle?.numero_documento ?? ''}`" ancho="760px" @cerrar="detalle = null">
      <template v-if="detalle">
        <p class="texto-gris">{{ detalle.proveedor }} (RUC {{ detalle.ruc }}) · {{ fecha(detalle.fecha_recepcion) }} · {{ detalle.responsable }}</p>
        <TablaLineasRecepcion :lineas="detalle.lineas" />
        <p class="total">Total <strong>{{ soles(detalle.total) }}</strong></p>
      </template>
    </Modal>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { catalogoApi, productosApi, proveedoresApi, recepcionesApi } from '@/api';
import { useSesion } from '@/stores/sesion';
import { useNotificaciones } from '@/stores/notificaciones';
import { soles, fecha, hoy } from '@/utils/formato';
import Tarjeta from '@/components/ui/Tarjeta.vue';
import Insignia from '@/components/ui/Insignia.vue';
import Icono from '@/components/ui/Icono.vue';
import Modal from '@/components/ui/Modal.vue';
import TablaLineasRecepcion from '@/components/recepcion/TablaLineasRecepcion.vue';

const { estado } = useSesion();
const usuario = computed(() => estado.usuario);
const avisos = useNotificaciones();

const catalogo = ref({ proveedores: [] });
const productos = ref([]);
const lotesProducto = ref([]);
const recepciones = ref([]);
const registrada = ref(null);
const detalle = ref(null);
const guardando = ref(false);

const recepcion = reactive({ id_proveedor: null, numero_documento: '', fecha_recepcion: hoy(), lineas: [] });
const lineaVacia = () => ({ id_producto: null, id_lote: 'nuevo', numero_lote: '', fecha_vencimiento: '', cantidad_recibida: 1, costo_unitario: null });
const nuevaLinea = reactive(lineaVacia());

const lineaValida = computed(() =>
  nuevaLinea.id_producto && nuevaLinea.cantidad_recibida > 0 && nuevaLinea.costo_unitario > 0
  && (nuevaLinea.id_lote !== 'nuevo' || (nuevaLinea.numero_lote && nuevaLinea.fecha_vencimiento)),
);
const total = computed(() => recepcion.lineas.reduce((s, l) => s + l.cantidad_recibida * l.costo_unitario, 0));
const puedeGuardar = computed(() => recepcion.id_proveedor && recepcion.numero_documento && recepcion.fecha_recepcion && recepcion.lineas.length);

async function cargarLotes() {
  nuevaLinea.id_lote = 'nuevo';
  try {
    lotesProducto.value = (await productosApi.detalle(nuevaLinea.id_producto)).lotes;
  } catch (e) {
    avisos.error(e);
  }
}

function agregarLinea() {
  const p = productos.value.find((x) => x.id_producto === nuevaLinea.id_producto);
  const lote = lotesProducto.value.find((l) => l.id_lote === nuevaLinea.id_lote);
  const esNuevo = nuevaLinea.id_lote === 'nuevo';
  recepcion.lineas.push({
    esNuevo,
    id_lote: esNuevo ? null : lote.id_lote,
    id_producto: p.id_producto,
    numero_lote: esNuevo ? nuevaLinea.numero_lote : lote.numero_lote,
    fecha_vencimiento: esNuevo ? nuevaLinea.fecha_vencimiento : lote.fecha_vencimiento,
    codigo_lote: `${p.codigo_producto}-${esNuevo ? nuevaLinea.numero_lote : lote.numero_lote}`,
    producto: `${p.nombre_producto} ${p.concentracion ?? ''}`,
    cantidad_recibida: nuevaLinea.cantidad_recibida,
    costo_unitario: nuevaLinea.costo_unitario,
  });
  Object.assign(nuevaLinea, lineaVacia());
  lotesProducto.value = [];
}

async function guardar() {
  guardando.value = true;
  try {
    registrada.value = await recepcionesApi.registrar({
      id_proveedor: recepcion.id_proveedor,
      numero_documento: recepcion.numero_documento,
      fecha_recepcion: recepcion.fecha_recepcion,
      lineas: recepcion.lineas.map((l) => (l.esNuevo
        ? { id_producto: l.id_producto, numero_lote: l.numero_lote, fecha_vencimiento: l.fecha_vencimiento, cantidad_recibida: l.cantidad_recibida, costo_unitario: l.costo_unitario }
        : { id_lote: l.id_lote, cantidad_recibida: l.cantidad_recibida, costo_unitario: l.costo_unitario })),
    });
    avisos.exito(`Recepción ${registrada.value.numero_documento} registrada. El stock ya está actualizado.`);
    registrada.value.avisos_precio.forEach((a) => avisos.info(a.mensaje));
    cargarRecepciones();
  } catch (e) {
    avisos.error(e.linea ? `Línea ${e.linea}: ${e.message}` : e.message);
  } finally {
    guardando.value = false;
  }
}

function nueva() {
  registrada.value = null;
  Object.assign(recepcion, { id_proveedor: null, numero_documento: '', fecha_recepcion: hoy(), lineas: [] });
}

// ---------- Alta rápida de proveedor (administrador y técnico) ----------
const proveedor = reactive({ abierto: false, ruc: '', razon_social: '' });
function abrirProveedor() {
  Object.assign(proveedor, { abierto: true, ruc: '', razon_social: '' });
}
async function guardarProveedor() {
  try {
    const nuevo = await proveedoresApi.crear({ ruc: proveedor.ruc, razon_social: proveedor.razon_social });
    catalogo.value = await catalogoApi.todo();
    recepcion.id_proveedor = nuevo.id_proveedor;
    proveedor.abierto = false;
    avisos.exito(`Proveedor ${nuevo.razon_social} registrado y seleccionado.`);
  } catch (e) {
    avisos.error(e);
  }
}

async function cargarRecepciones() {
  try {
    recepciones.value = await recepcionesApi.listar();
  } catch (e) {
    avisos.error(e);
  }
}
async function verDetalle(id) {
  try {
    detalle.value = await recepcionesApi.detalle(id);
  } catch (e) {
    avisos.error(e);
  }
}

onMounted(async () => {
  try {
    [catalogo.value, productos.value] = await Promise.all([catalogoApi.todo(), productosApi.listar()]);
  } catch (e) {
    avisos.error(e);
  }
  cargarRecepciones();
});
</script>

<style scoped>
.agregar { display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap; margin-bottom: 16px; padding: 14px; background: var(--cabecera-tabla); border-radius: 10px; }
.agregar .campo { flex: 1; min-width: 150px; }
.agregar .producto { flex: 2; min-width: 240px; }
.agregar .chico { flex: 0 0 120px; min-width: 110px; }
.pie-recepcion {
  margin-top: 20px; background: var(--superficie); border-radius: var(--radio); box-shadow: var(--sombra); padding: 18px 22px;
  display: flex; align-items: center; gap: 22px;
}
.pie-recepcion .aviso { flex: 1; margin: 0; }
.total-pie { display: flex; flex-direction: column; font-size: 12.5px; }
.total-pie strong { font-size: 24px; color: var(--titulo); }
.boton-grande { padding: 14px 28px; font-size: 15px; }
.total { text-align: right; font-size: 14px; margin: 14px 0 0; }
.total strong { font-size: 20px; margin-left: 8px; color: var(--titulo); }
.aviso-precio { margin-bottom: 12px; }
.enlace-nuevo { border: 0; background: none; color: var(--primario); font-weight: 600; font-size: 12px; cursor: pointer; padding: 0 0 0 6px; }
</style>
