<template>
  <div class="pagina">
    <div class="pagina-titulo">
      <div>
        <h1>Promociones</h1>
        <p>Crea descuentos por categoría o por producto. Se aplican solos al vender, solo dentro de su vigencia.</p>
      </div>
      <button class="boton" type="button" @click="abrir"><Icono nombre="mas" :tamano="18" /> Nueva promoción</button>
    </div>

    <Tarjeta titulo="Promociones registradas" subtitulo="Si dos promociones aplican al mismo producto, la base usa la que deja el precio más bajo">
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>Nombre</th><th>Descuento</th><th>Vigencia</th><th>Alcance</th><th>Estado</th><th>Creada por</th><th></th></tr></thead>
          <tbody>
            <tr v-if="!promociones.length"><td colspan="7" class="texto-gris">Aún no hay promociones.</td></tr>
            <tr v-for="p in promociones" :key="p.id_promocion">
              <td><strong>{{ p.nombre }}</strong></td>
              <td class="texto-ok">{{ p.tipo_descuento === 'PORCENTAJE' ? `${p.valor} %` : `${soles(p.valor)} por empaque` }}</td>
              <td>{{ fecha(p.fecha_inicio) }} – {{ fecha(p.fecha_fin) }}</td>
              <td><div class="chips"><span v-for="a in p.alcance" :key="a.tipo + a.id" class="chip">{{ a.tipo === 'CATEGORIA' ? '▸ ' : '' }}{{ a.nombre }}</span></div></td>
              <td><Insignia :texto="estadoDe(p)" /></td>
              <td>{{ p.creado_por }}</td>
              <td><button v-if="p.estado === 'ACTIVA'" class="boton boton-peligro boton-chico" type="button" @click="cancelar(p)">Cancelar</button></td>
            </tr>
          </tbody>
        </table>
      </div>
    </Tarjeta>

    <Modal :abierto="form.abierto" titulo="Nueva promoción" ancho="760px" @cerrar="form.abierto = false">
      <form id="form-promo" class="formulario" @submit.prevent="guardar">
        <div class="formulario formulario-2">
          <div class="campo" style="grid-column: span 2"><label>Nombre</label><input v-model.trim="form.nombre" class="control" placeholder="Día de la Madre 2027" maxlength="80" required /></div>
          <div class="campo"><label>Tipo de descuento</label>
            <div class="segmentado">
              <button type="button" :class="{ activo: form.tipo_descuento === 'PORCENTAJE' }" @click="form.tipo_descuento = 'PORCENTAJE'">Porcentaje (%)</button>
              <button type="button" :class="{ activo: form.tipo_descuento === 'MONTO' }" @click="form.tipo_descuento = 'MONTO'">Monto (S/)</button>
            </div></div>
          <div class="campo"><label>{{ form.tipo_descuento === 'PORCENTAJE' ? 'Porcentaje (menor que 100)' : 'Monto por empaque (S/)' }}</label>
            <input v-model.number="form.valor" class="control" type="number" step="0.01" min="0.01" required /></div>
          <div class="campo"><label>Desde</label><input v-model="form.fecha_inicio" class="control" type="date" required /></div>
          <div class="campo"><label>Hasta</label><input v-model="form.fecha_fin" class="control" type="date" required /></div>
        </div>

        <div class="alcance">
          <div>
            <p class="subtitulo">Categorías completas</p>
            <label v-for="c in catalogo.categorias" :key="c.id_categoria" class="opcion">
              <input v-model="form.categorias" type="checkbox" :value="c.id_categoria" /> {{ c.nombre_categoria }}
            </label>
          </div>
          <div>
            <p class="subtitulo">Productos sueltos</p>
            <input v-model="filtroProducto" class="control control-chico" placeholder="Filtrar productos…" />
            <div class="lista-productos">
              <label v-for="p in productosFiltrados" :key="p.id_producto" class="opcion">
                <input v-model="form.productos" type="checkbox" :value="p.id_producto" /> {{ p.codigo_producto }} · {{ p.nombre_producto }} {{ p.concentracion ?? '' }}
              </label>
            </div>
          </div>
        </div>
        <p class="ayuda">Elige al menos una categoría o un producto.</p>
      </form>
      <template #pie>
        <button class="boton boton-secundario" type="button" @click="form.abierto = false">Cancelar</button>
        <button class="boton" type="submit" form="form-promo" :disabled="!form.categorias.length && !form.productos.length">Crear promoción</button>
      </template>
    </Modal>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { catalogoApi, productosApi, promocionesApi } from '@/api';
import { useNotificaciones } from '@/stores/notificaciones';
import { soles, fecha, hoy } from '@/utils/formato';
import Tarjeta from '@/components/ui/Tarjeta.vue';
import Insignia from '@/components/ui/Insignia.vue';
import Icono from '@/components/ui/Icono.vue';
import Modal from '@/components/ui/Modal.vue';

const avisos = useNotificaciones();
const promociones = ref([]);
const catalogo = ref({ categorias: [] });
const productos = ref([]);
const filtroProducto = ref('');
const form = reactive({ abierto: false, nombre: '', tipo_descuento: 'PORCENTAJE', valor: 10, fecha_inicio: hoy(), fecha_fin: hoy(), categorias: [], productos: [] });

const productosFiltrados = computed(() => {
  const f = filtroProducto.value.toLowerCase();
  return productos.value.filter((p) => !f || `${p.codigo_producto} ${p.nombre_producto}`.toLowerCase().includes(f));
});

const estadoDe = (p) => (p.estado === 'CANCELADA' ? 'CANCELADA' : p.vigente ? 'VIGENTE' : p.fecha_inicio > hoy() ? 'PROGRAMADA' : 'VENCIDO');

async function cargar() {
  try {
    promociones.value = await promocionesApi.listar();
  } catch (e) {
    avisos.error(e);
  }
}

function abrir() {
  Object.assign(form, { abierto: true, nombre: '', tipo_descuento: 'PORCENTAJE', valor: 10, fecha_inicio: hoy(), fecha_fin: hoy(), categorias: [], productos: [] });
}

async function guardar() {
  try {
    const { abierto, ...datos } = form;
    await promocionesApi.crear(datos);
    avisos.exito(`Promoción «${form.nombre}» creada.`);
    form.abierto = false;
    cargar();
  } catch (e) {
    avisos.error(e);
  }
}

async function cancelar(p) {
  if (!confirm(`¿Cancelar la promoción «${p.nombre}»? Ya no se aplicará en las ventas.`)) return;
  try {
    await promocionesApi.cancelar(p.id_promocion);
    avisos.exito('Promoción cancelada.');
    cargar();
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
  cargar();
});
</script>

<style scoped>
.alcance { display: grid; grid-template-columns: 1fr 1.4fr; gap: 20px; margin-top: 6px; }
.subtitulo { font-size: 12px; font-weight: 600; color: var(--gris); margin: 0 0 8px; }
.opcion { display: flex; gap: 8px; align-items: center; font-size: 13.5px; padding: 5px 0; color: var(--titulo); cursor: pointer; }
.lista-productos { max-height: 220px; overflow-y: auto; margin-top: 8px; border: 1px solid var(--linea); border-radius: 8px; padding: 4px 10px; }
</style>
