<template>
  <div class="pagina">
    <div class="pagina-titulo">
      <div>
        <h1>Catálogo</h1>
        <p>Datos base de la botica: categorías, laboratorios, ubicaciones y empleados.</p>
      </div>
    </div>

    <div class="segmentado pestanas">
      <button v-for="(def, clave) in ENTIDADES" :key="clave" type="button" :class="{ activo: entidad === clave }" @click="cambiar(clave)">{{ def.titulo }}</button>
    </div>

    <div class="rejilla columnas">
      <Tarjeta :titulo="ENTIDADES[entidad].titulo" :subtitulo="`${filas.length} registros`">
        <div class="tabla-contenedor">
          <table class="tabla">
            <thead><tr><th v-for="c in ENTIDADES[entidad].campos" :key="c.campo">{{ c.titulo }}</th><th></th></tr></thead>
            <tbody>
              <tr v-for="f in filas" :key="f[ENTIDADES[entidad].id]">
                <td v-for="c in ENTIDADES[entidad].campos" :key="c.campo">
                  <input v-if="editando === f[ENTIDADES[entidad].id]" v-model.trim="edicion[c.campo]" class="control control-chico" :maxlength="c.max" />
                  <span v-else>{{ f[c.campo] }}</span>
                </td>
                <td class="acciones">
                  <template v-if="editando === f[ENTIDADES[entidad].id]">
                    <button class="boton boton-chico" type="button" @click="guardarEdicion(f)">Guardar</button>
                    <button class="boton boton-texto boton-chico" type="button" @click="editando = null">Cancelar</button>
                  </template>
                  <button v-else class="boton boton-texto boton-chico" type="button" @click="editar(f)"><Icono nombre="editar" :tamano="16" /> Editar</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </Tarjeta>

      <Tarjeta :titulo="`Agregar ${ENTIDADES[entidad].singular}`">
        <form class="formulario" @submit.prevent="crear">
          <div v-for="c in ENTIDADES[entidad].campos" :key="c.campo" class="campo">
            <label>{{ c.titulo }}</label>
            <input v-model.trim="nuevo[c.campo]" class="control" :maxlength="c.max" :placeholder="c.ejemplo" required />
          </div>
          <button class="boton" type="submit">Agregar</button>
        </form>
      </Tarjeta>
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { catalogoApi } from '@/api';
import { useNotificaciones } from '@/stores/notificaciones';
import Tarjeta from '@/components/ui/Tarjeta.vue';
import Icono from '@/components/ui/Icono.vue';

const avisos = useNotificaciones();

// Coinciden con CatalogoRepository::ENTIDADES del backend
const ENTIDADES = {
  categorias: { titulo: 'Categorías', singular: 'categoría', id: 'id_categoria', campos: [{ campo: 'nombre_categoria', titulo: 'Nombre', max: 60, ejemplo: 'Dermatológicos' }] },
  laboratorios: { titulo: 'Laboratorios', singular: 'laboratorio', id: 'id_laboratorio', campos: [{ campo: 'nombre_laboratorio', titulo: 'Nombre', max: 60, ejemplo: 'Hersil' }] },
  ubicaciones: { titulo: 'Ubicaciones', singular: 'ubicación', id: 'id_ubicacion', campos: [{ campo: 'zona', titulo: 'Zona', max: 40, ejemplo: 'Almacén' }, { campo: 'estante', titulo: 'Estante', max: 20, ejemplo: 'C1' }] },
  empleados: { titulo: 'Empleados', singular: 'empleado', id: 'id_empleado', campos: [{ campo: 'dni', titulo: 'DNI', max: 8, ejemplo: '8 dígitos' }, { campo: 'nombre_empleado', titulo: 'Nombre completo', max: 100 }, { campo: 'cargo', titulo: 'Cargo', max: 40, ejemplo: 'Técnico de farmacia' }] },
};

const entidad = ref('categorias');
const filas = ref([]);
const nuevo = reactive({});
const editando = ref(null);
const edicion = reactive({});

async function cargar() {
  try {
    filas.value = await catalogoApi.listar(entidad.value);
  } catch (e) {
    avisos.error(e);
  }
}

function cambiar(clave) {
  entidad.value = clave;
  editando.value = null;
  Object.keys(nuevo).forEach((k) => delete nuevo[k]);
  cargar();
}

async function crear() {
  try {
    await catalogoApi.crear(entidad.value, { ...nuevo });
    avisos.exito(`${ENTIDADES[entidad.value].singular[0].toUpperCase()}${ENTIDADES[entidad.value].singular.slice(1)} agregado.`);
    Object.keys(nuevo).forEach((k) => delete nuevo[k]);
    cargar();
  } catch (e) {
    avisos.error(e);
  }
}

function editar(f) {
  editando.value = f[ENTIDADES[entidad.value].id];
  ENTIDADES[entidad.value].campos.forEach((c) => { edicion[c.campo] = f[c.campo]; });
}

async function guardarEdicion(f) {
  const datos = Object.fromEntries(ENTIDADES[entidad.value].campos.map((c) => [c.campo, edicion[c.campo]]));
  try {
    await catalogoApi.actualizar(entidad.value, f[ENTIDADES[entidad.value].id], datos);
    avisos.exito('Cambios guardados.');
    editando.value = null;
    cargar();
  } catch (e) {
    avisos.error(e);
  }
}

onMounted(cargar);
</script>

<style scoped>
.pestanas { margin-bottom: 20px; }
.columnas { grid-template-columns: 2fr 1fr; align-items: start; }
.acciones { display: flex; gap: 6px; justify-content: flex-end; }
@media (max-width: 1100px) { .columnas { grid-template-columns: 1fr; } }
</style>
