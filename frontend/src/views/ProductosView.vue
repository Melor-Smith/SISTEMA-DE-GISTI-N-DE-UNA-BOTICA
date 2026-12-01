<template>
  <div class="pagina">
    <div class="pagina-titulo">
      <div>
        <h1>Productos y lotes</h1>
        <p>Consulta el catálogo y controla la disponibilidad de tus productos.</p>
      </div>
    </div>

    <div class="barra-herramientas">
      <div class="crece buscador">
        <input v-model="filtros.q" class="control" placeholder="Buscar por código o producto…" @input="buscarConPausa" />
        <Icono nombre="buscar" :tamano="18" />
      </div>
      <select v-model="filtros.id_categoria" class="control filtro" @change="cargar">
        <option :value="null">Categoría: todas</option>
        <option v-for="c in catalogo.categorias" :key="c.id_categoria" :value="c.id_categoria">{{ c.nombre_categoria }}</option>
      </select>
      <select v-model="filtros.id_ubicacion" class="control filtro" @change="cargar">
        <option :value="null">Ubicación: todas</option>
        <option v-for="u in catalogo.ubicaciones" :key="u.id_ubicacion" :value="u.id_ubicacion">{{ u.zona }} - {{ u.estante }}</option>
      </select>
      <button v-if="esAdministrador" class="boton" type="button" @click="abrirFormulario(null)">
        <Icono nombre="mas" :tamano="18" /> Nuevo Producto
      </button>
    </div>

    <Tarjeta titulo="Catálogo de productos" subtitulo="Disponibilidad actual · haz clic en un producto para ver sus lotes">
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead>
            <tr>
              <th>Código</th><th>Producto</th><th>Categoría</th><th>Ubicación</th><th>Reg. Sanitario</th>
              <th class="num">Precio Venta</th>
              <template v-if="esAdministrador"><th class="num">Costo Prom.</th><th class="num">Margen Obj.</th></template>
              <th class="num">Stock</th><th class="num">Mín.</th><th>Estado</th>
              <th v-if="esAdministrador"></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in productos" :key="p.id_producto" class="seleccionable"
                :class="{ activa: seleccionado?.id_producto === p.id_producto }" @click="seleccionar(p)">
              <td class="codigo">{{ p.codigo_producto }}</td>
              <td>{{ p.nombre_producto }} {{ p.concentracion }}</td>
              <td>{{ p.nombre_categoria }}</td>
              <td>{{ p.ubicacion }}</td>
              <td>{{ p.registro_sanitario }}</td>
              <td class="num">{{ soles(p.precio_venta) }}</td>
              <template v-if="esAdministrador">
                <td class="num">{{ soles(p.costo_promedio) }}</td>
                <td class="num">{{ porcentaje(p.margen_objetivo * 100) }}</td>
              </template>
              <td class="num" :class="{ 'texto-error': p.stock_vendible === 0 }">{{ p.stock_vendible }}</td>
              <td class="num">{{ p.stock_minimo }}</td>
              <td><Insignia :texto="p.estado" /></td>
              <td v-if="esAdministrador">
                <button class="boton boton-texto boton-chico" type="button" @click.stop="abrirFormulario(p)">
                  <Icono nombre="editar" :tamano="16" /> Editar
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-if="cargando" class="cargando">Cargando…</p>
      <div class="pie-tabla">
        <span>Mostrando {{ productos.length }} productos</span>
        <span>Los precios de venta están expresados en soles (S/).</span>
      </div>
    </Tarjeta>

    <div class="separador"></div>

    <Tarjeta v-if="seleccionado" :titulo="`Lotes de ${seleccionado.nombre_producto} ${seleccionado.concentracion ?? ''}`">
      <template #acciones><span class="codigo">{{ seleccionado.codigo_producto }}</span></template>
      <p v-if="!lotes.length" class="cargando">Este producto aún no tiene lotes.</p>
      <div class="lotes">
        <div v-for="l in lotes" :key="l.id_lote" class="lote" :class="{ vencido: l.vencido }">
          <span class="codigo">{{ l.codigo_lote }}</span>
          <span>{{ l.stock_actual }} und disponibles</span>
          <small>Vence: {{ fecha(l.fecha_vencimiento) }}</small>
          <Insignia v-if="l.vencido" texto="VENCIDO" />
        </div>
      </div>
      <p class="total-lotes">Total: <strong>{{ totalLotes }} und</strong></p>
    </Tarjeta>

    <Modal :abierto="formulario.abierto" :titulo="formulario.id ? 'Editar producto' : 'Nuevo producto'" ancho="720px" @cerrar="formulario.abierto = false">
      <form id="form-producto" class="formulario formulario-3" @submit.prevent="guardar">
        <div class="campo"><label>Código</label><input v-model.trim="formulario.datos.codigo_producto" class="control" :disabled="!!formulario.id" required maxlength="15" /></div>
        <div class="campo" style="grid-column: span 2"><label>Nombre</label><input v-model.trim="formulario.datos.nombre_producto" class="control" required maxlength="100" /></div>
        <div class="campo"><label>Concentración</label><input v-model.trim="formulario.datos.concentracion" class="control" placeholder="500 mg" maxlength="30" /></div>
        <div class="campo"><label>Forma farmacéutica</label><input v-model.trim="formulario.datos.forma_farmaceutica" class="control" required placeholder="Tableta" maxlength="30" /></div>
        <div class="campo"><label>Registro sanitario</label><input v-model.trim="formulario.datos.registro_sanitario" class="control" :disabled="!!formulario.id" required placeholder="EN-01245" maxlength="20" /></div>
        <div class="campo"><label>Tipo de empaque</label><input v-model.trim="formulario.datos.tipo_empaque" class="control" required placeholder="Caja" maxlength="20" /></div>
        <div class="campo"><label>Unidades por empaque</label><input v-model.number="formulario.datos.unidades_por_empaque" class="control" type="number" min="1" required /></div>
        <div class="campo"><label>Stock mínimo</label><input v-model.number="formulario.datos.stock_minimo" class="control" type="number" min="0" required /></div>
        <div class="campo"><label>Categoría</label>
          <select v-model="formulario.datos.id_categoria" class="control" required>
            <option v-for="c in catalogo.categorias" :key="c.id_categoria" :value="c.id_categoria">{{ c.nombre_categoria }}</option>
          </select></div>
        <div class="campo"><label>Laboratorio</label>
          <select v-model="formulario.datos.id_laboratorio" class="control" required>
            <option v-for="l in catalogo.laboratorios" :key="l.id_laboratorio" :value="l.id_laboratorio">{{ l.nombre_laboratorio }}</option>
          </select></div>
        <div class="campo"><label>Ubicación</label>
          <select v-model="formulario.datos.id_ubicacion" class="control" required>
            <option v-for="u in catalogo.ubicaciones" :key="u.id_ubicacion" :value="u.id_ubicacion">{{ u.zona }} - {{ u.estante }}</option>
          </select></div>
        <div class="campo"><label>Precio de venta (S/)</label><input v-model.number="formulario.datos.precio_venta" class="control" type="number" step="0.01" min="0.01" required /></div>
        <div class="campo"><label>Margen objetivo (%)</label><input v-model.number="formulario.margenPct" class="control" type="number" step="1" min="0" max="99" required /></div>
        <div v-if="formulario.id" class="campo"><label>Costo promedio</label><input :value="soles(formulario.costo)" class="control" readonly /></div>
      </form>
      <p class="ayuda">El costo promedio no se edita: lo calcula la base de datos con cada recepción. Si una compra sube el costo, el precio sube solo hasta cubrir el margen objetivo.</p>
      <template #pie>
        <button class="boton boton-secundario" type="button" @click="formulario.abierto = false">Cancelar</button>
        <button class="boton" type="submit" form="form-producto" :disabled="formulario.guardando">Guardar</button>
      </template>
    </Modal>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { catalogoApi, productosApi } from '@/api';
import { useSesion } from '@/stores/sesion';
import { useNotificaciones } from '@/stores/notificaciones';
import { soles, porcentaje, fecha } from '@/utils/formato';
import Tarjeta from '@/components/ui/Tarjeta.vue';
import Insignia from '@/components/ui/Insignia.vue';
import Icono from '@/components/ui/Icono.vue';
import Modal from '@/components/ui/Modal.vue';

const { esAdministrador } = useSesion();
const avisos = useNotificaciones();

const productos = ref([]);
const catalogo = ref({ categorias: [], ubicaciones: [], laboratorios: [] });
const filtros = reactive({ q: '', id_categoria: null, id_ubicacion: null });
const seleccionado = ref(null);
const lotes = ref([]);
const cargando = ref(false);
const totalLotes = computed(() => lotes.value.filter((l) => !l.vencido).reduce((s, l) => s + l.stock_actual, 0));

async function cargar() {
  cargando.value = true;
  try {
    productos.value = await productosApi.listar({
      q: filtros.q || undefined, id_categoria: filtros.id_categoria ?? undefined, id_ubicacion: filtros.id_ubicacion ?? undefined,
    });
  } catch (e) {
    avisos.error(e);
  } finally {
    cargando.value = false;
  }
}

let pausa;
function buscarConPausa() {
  clearTimeout(pausa);
  pausa = setTimeout(cargar, 300);
}

async function seleccionar(p) {
  seleccionado.value = p;
  try {
    lotes.value = (await productosApi.detalle(p.id_producto)).lotes;
  } catch (e) {
    avisos.error(e);
  }
}

// ---------- Formulario (solo administrador) ----------
const formulario = reactive({ abierto: false, id: null, datos: {}, margenPct: 25, costo: null, guardando: false });

function abrirFormulario(p) {
  formulario.id = p?.id_producto ?? null;
  formulario.costo = p?.costo_promedio ?? null;
  formulario.margenPct = p ? Math.round(p.margen_objetivo * 100) : 25;
  formulario.datos = p
    ? { codigo_producto: p.codigo_producto, nombre_producto: p.nombre_producto, concentracion: p.concentracion,
        forma_farmaceutica: p.forma_farmaceutica, tipo_empaque: p.tipo_empaque, unidades_por_empaque: p.unidades_por_empaque,
        registro_sanitario: p.registro_sanitario, precio_venta: p.precio_venta, stock_minimo: p.stock_minimo,
        id_categoria: p.id_categoria, id_laboratorio: p.id_laboratorio, id_ubicacion: p.id_ubicacion }
    : { tipo_empaque: 'Caja', unidades_por_empaque: 1, stock_minimo: 0 };
  formulario.abierto = true;
}

async function guardar() {
  formulario.guardando = true;
  const datos = { ...formulario.datos, margen_objetivo: formulario.margenPct / 100 };
  try {
    if (formulario.id) {
      delete datos.codigo_producto;
      delete datos.registro_sanitario;
      await productosApi.actualizar(formulario.id, datos);
      avisos.exito('Producto actualizado. Si cambió el precio, quedó en el historial de precios.');
    } else {
      await productosApi.crear(datos);
      avisos.exito('Producto creado. Su costo se fijará con la primera recepción.');
    }
    formulario.abierto = false;
    await cargar();
  } catch (e) {
    avisos.error(e);
  } finally {
    formulario.guardando = false;
  }
}

onMounted(async () => {
  try {
    catalogo.value = await catalogoApi.todo();
  } catch (e) {
    avisos.error(e);
  }
  await cargar();
  if (productos.value.length) seleccionar(productos.value[0]);
});
</script>

<style scoped>
.buscador { position: relative; }
.buscador svg { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: var(--gris); }
.filtro { width: 200px; }
.lotes { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 12px; }
.lote { display: flex; flex-direction: column; gap: 4px; padding: 12px 14px; border: 1px solid var(--linea); border-radius: 10px; font-size: 13.5px; }
.lote.vencido { background: var(--error-bg); border-color: var(--error-borde); }
.lote small { color: var(--gris); }
.total-lotes { text-align: right; margin: 14px 0 0; font-size: 14px; }
</style>
