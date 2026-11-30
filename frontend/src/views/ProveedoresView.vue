<template>
  <div class="pagina">
    <div class="pagina-titulo">
      <div>
        <h1>Proveedores</h1>
        <p>Directorio de distribuidoras y lo que se les ha comprado.</p>
      </div>
    </div>

    <div class="rejilla rejilla-3">
      <Kpi etiqueta="Proveedores registrados" :valor="proveedores.length" />
      <Kpi etiqueta="Empaques recibidos" :valor="numero(totales.empaques)" />
      <Kpi etiqueta="Total comprado" :valor="soles(totales.importe)" destacado />
    </div>

    <div class="separador"></div>

    <div class="rejilla columnas">
      <Tarjeta titulo="Directorio de proveedores">
        <template #acciones><input v-model="filtro" class="control control-chico" placeholder="Buscar por RUC o razón social…" /></template>
        <div class="tabla-contenedor">
          <table class="tabla">
            <thead><tr><th>RUC</th><th>Razón social</th><th class="num">Recepciones</th><th class="num">Empaques</th><th class="num">Importe comprado</th><th></th></tr></thead>
            <tbody>
              <template v-for="p in filtrados" :key="p.id_proveedor">
                <tr>
                  <td class="codigo">{{ p.ruc }}</td>
                  <td>{{ p.razon_social }}</td>
                  <td class="num">{{ p.recepciones }}</td>
                  <td class="num">{{ p.empaques_recibidos }}</td>
                  <td class="num">{{ soles(p.importe_comprado) }}</td>
                  <td><button class="boton boton-texto boton-chico" type="button" @click="alternar(p.id_proveedor)">{{ abierto === p.id_proveedor ? 'Ocultar' : 'Ver historial' }}</button></td>
                </tr>
                <tr v-if="abierto === p.id_proveedor">
                  <td colspan="6" class="historial">
                    <p v-if="!historialDe(p.id_proveedor).length" class="texto-gris">Sin recepciones.</p>
                    <div v-for="r in historialDe(p.id_proveedor)" :key="r.id_recepcion" class="recepcion">
                      <span class="codigo">{{ r.numero_documento }}</span><span>{{ fecha(r.fecha_recepcion) }}</span>
                      <span>{{ r.lineas }} lotes</span><strong>{{ soles(r.total) }}</strong>
                    </div>
                  </td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
      </Tarjeta>

      <Tarjeta titulo="Nuevo proveedor">
        <form class="formulario" @submit.prevent="guardar">
          <div class="campo"><label>RUC</label><input v-model.trim="nuevo.ruc" class="control" maxlength="11" inputmode="numeric" required />
            <span class="ayuda">11 dígitos · debe iniciar con 10, 15, 17 o 20.</span></div>
          <div class="campo"><label>Razón social</label><input v-model.trim="nuevo.razon_social" class="control" maxlength="100" required /></div>
          <button class="boton" type="submit">Guardar proveedor</button>
        </form>
      </Tarjeta>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { catalogoApi, recepcionesApi, reportesApi } from '@/api';
import { useNotificaciones } from '@/stores/notificaciones';
import { soles, numero, fecha } from '@/utils/formato';
import Tarjeta from '@/components/ui/Tarjeta.vue';
import Kpi from '@/components/ui/Kpi.vue';

const avisos = useNotificaciones();
const proveedores = ref([]);
const recepciones = ref([]);
const filtro = ref('');
const abierto = ref(null);
const nuevo = reactive({ ruc: '', razon_social: '' });

const filtrados = computed(() => {
  const f = filtro.value.toLowerCase();
  return proveedores.value.filter((p) => !f || `${p.ruc} ${p.razon_social}`.toLowerCase().includes(f));
});
const totales = computed(() => ({
  empaques: proveedores.value.reduce((s, p) => s + p.empaques_recibidos, 0),
  importe: proveedores.value.reduce((s, p) => s + p.importe_comprado, 0),
}));
const historialDe = (id) => recepciones.value.filter((r) => r.id_proveedor === id);
const alternar = (id) => { abierto.value = abierto.value === id ? null : id; };

async function cargar() {
  try {
    [proveedores.value, recepciones.value] = await Promise.all([reportesApi.proveedores(), recepcionesApi.listar()]);
  } catch (e) {
    avisos.error(e);
  }
}

async function guardar() {
  try {
    await catalogoApi.crear('proveedores', { ...nuevo });
    avisos.exito(`Proveedor ${nuevo.razon_social} registrado.`);
    Object.assign(nuevo, { ruc: '', razon_social: '' });
    cargar();
  } catch (e) {
    avisos.error(e);
  }
}

onMounted(cargar);
</script>

<style scoped>
.columnas { grid-template-columns: 2.2fr 1fr; align-items: start; }
.historial { background: var(--cabecera-tabla); }
.recepcion { display: grid; grid-template-columns: 140px 110px 1fr auto; gap: 12px; padding: 6px 0; font-size: 13px; }
@media (max-width: 1100px) { .columnas { grid-template-columns: 1fr; } }
</style>
