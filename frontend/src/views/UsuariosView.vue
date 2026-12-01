<template>
  <div class="pagina">
    <div class="pagina-titulo">
      <div>
        <h1>Usuarios</h1>
        <p>Cuentas de acceso del personal y su rol: Administrador (ve ventas y reportes) o Técnico (registra ventas, compras y movimientos).</p>
      </div>
      <button class="boton" type="button" @click="abrirNuevo"><Icono nombre="mas" :tamano="18" /> Nuevo usuario</button>
    </div>

    <Tarjeta titulo="Cuentas de acceso" subtitulo="Una cuenta por empleado. Las contraseñas se guardan cifradas (bcrypt).">
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>Usuario</th><th>Empleado</th><th>Cargo</th><th>DNI</th><th>Rol</th><th>Estado</th><th></th></tr></thead>
          <tbody>
            <tr v-for="u in usuarios" :key="u.id_usuario">
              <td class="codigo">{{ u.usuario }}</td>
              <td>{{ u.nombre_empleado }}</td>
              <td>{{ u.cargo }}</td>
              <td>{{ u.dni }}</td>
              <td>
                <select class="control control-chico rol" :value="u.rol" :disabled="u.id_usuario === yo" @change="cambiar(u, { rol: $event.target.value })">
                  <option value="DUENO">Administrador</option>
                  <option value="RECEPCIONISTA">Técnico</option>
                </select>
              </td>
              <td><Insignia :texto="u.activo ? 'ACTIVO' : 'INACTIVO'" /></td>
              <td class="acciones">
                <button class="boton boton-texto boton-chico" type="button" @click="abrirClave(u)"><Icono nombre="llave" :tamano="16" /> Contraseña</button>
                <button v-if="u.id_usuario !== yo" class="boton boton-chico" :class="u.activo ? 'boton-peligro' : 'boton-secundario'" type="button"
                        @click="cambiar(u, { activo: !u.activo })">{{ u.activo ? 'Desactivar' : 'Activar' }}</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </Tarjeta>

    <Modal :abierto="nuevo.abierto" titulo="Nuevo usuario" @cerrar="nuevo.abierto = false">
      <form id="form-usuario" class="formulario" @submit.prevent="crear">
        <div class="campo"><label>Empleado</label>
          <select v-model="nuevo.id_empleado" class="control" required>
            <option :value="null" disabled>Seleccione…</option>
            <option v-for="e in empleadosSinCuenta" :key="e.id_empleado" :value="e.id_empleado">{{ e.nombre_empleado }} · {{ e.cargo }}</option>
          </select>
          <span class="ayuda">Si no aparece, regístralo primero en Catálogo → Empleados.</span></div>
        <div class="campo"><label>Usuario</label><input v-model.trim="nuevo.usuario" class="control" maxlength="30" pattern="[A-Za-z0-9._\-]+" required /></div>
        <div class="campo"><label>Contraseña (mínimo 8 caracteres)</label><input v-model="nuevo.clave" class="control" type="password" minlength="8" autocomplete="new-password" required /></div>
        <div class="campo"><label>Rol</label>
          <div class="segmentado">
            <button type="button" :class="{ activo: nuevo.rol === 'RECEPCIONISTA' }" @click="nuevo.rol = 'RECEPCIONISTA'">Técnico</button>
            <button type="button" :class="{ activo: nuevo.rol === 'DUENO' }" @click="nuevo.rol = 'DUENO'">Administrador</button>
          </div></div>
      </form>
      <template #pie>
        <button class="boton boton-secundario" type="button" @click="nuevo.abierto = false">Cancelar</button>
        <button class="boton" type="submit" form="form-usuario">Crear usuario</button>
      </template>
    </Modal>

    <Modal :abierto="!!clave.usuario" :titulo="`Nueva contraseña · ${clave.usuario?.usuario ?? ''}`" @cerrar="clave.usuario = null">
      <div class="campo"><label>Nueva contraseña (mínimo 8 caracteres)</label><input v-model="clave.valor" class="control" type="password" minlength="8" autocomplete="new-password" /></div>
      <template #pie>
        <button class="boton boton-secundario" type="button" @click="clave.usuario = null">Cancelar</button>
        <button class="boton" type="button" :disabled="clave.valor.length < 8" @click="guardarClave">Guardar</button>
      </template>
    </Modal>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { catalogoApi, usuariosApi } from '@/api';
import { useSesion } from '@/stores/sesion';
import { useNotificaciones } from '@/stores/notificaciones';
import Tarjeta from '@/components/ui/Tarjeta.vue';
import Insignia from '@/components/ui/Insignia.vue';
import Icono from '@/components/ui/Icono.vue';
import Modal from '@/components/ui/Modal.vue';

const { estado } = useSesion();
const yo = computed(() => estado.usuario?.id_usuario);
const avisos = useNotificaciones();

const usuarios = ref([]);
const empleados = ref([]);
const nuevo = reactive({ abierto: false, id_empleado: null, usuario: '', clave: '', rol: 'RECEPCIONISTA' });
const clave = reactive({ usuario: null, valor: '' });

const empleadosSinCuenta = computed(() => empleados.value.filter((e) => !usuarios.value.some((u) => u.id_empleado === e.id_empleado)));

async function cargar() {
  try {
    [usuarios.value, empleados.value] = await Promise.all([usuariosApi.listar(), catalogoApi.listar('empleados')]);
  } catch (e) {
    avisos.error(e);
  }
}

function abrirNuevo() {
  Object.assign(nuevo, { abierto: true, id_empleado: null, usuario: '', clave: '', rol: 'RECEPCIONISTA' });
}

async function crear() {
  try {
    const { abierto, ...datos } = nuevo;
    await usuariosApi.crear(datos);
    avisos.exito(`Usuario ${nuevo.usuario} creado.`);
    nuevo.abierto = false;
    cargar();
  } catch (e) {
    avisos.error(e);
  }
}

async function cambiar(u, datos) {
  try {
    await usuariosApi.actualizar(u.id_usuario, datos);
    avisos.exito('Cuenta actualizada.');
    cargar();
  } catch (e) {
    avisos.error(e);
    cargar();
  }
}

function abrirClave(u) {
  clave.usuario = u;
  clave.valor = '';
}
async function guardarClave() {
  try {
    await usuariosApi.cambiarClave(clave.usuario.id_usuario, clave.valor);
    avisos.exito(`Contraseña de ${clave.usuario.usuario} actualizada.`);
    clave.usuario = null;
  } catch (e) {
    avisos.error(e);
  }
}

onMounted(cargar);
</script>

<style scoped>
.rol { width: 150px; }
.acciones { display: flex; gap: 6px; }
</style>
