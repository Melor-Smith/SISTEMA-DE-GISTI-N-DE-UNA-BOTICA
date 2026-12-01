<template>
  <div class="pagina">
    <div class="pagina-titulo">
      <div>
        <h1>Usuarios</h1>
        <p>Cuentas del personal. El nombre que registres aquí es el que aparece en las ventas como quien atendió.</p>
      </div>
      <button class="boton" type="button" @click="abrirNuevo"><Icono nombre="mas" :tamano="18" /> Nuevo usuario</button>
    </div>

    <div class="rejilla rejilla-2 roles">
      <div class="rol">
        <Insignia texto="Administrador" tipo="ok" />
        <p>Ve todas las ventas y los reportes, crea usuarios, fija precios y promociones, anula ventas y cierra meses.</p>
      </div>
      <div class="rol">
        <Insignia texto="Técnico" tipo="alerta" />
        <p>Atiende las ventas (con su nombre) y registra compras, bajas, ajustes y proveedores. Solo ve sus ventas del día.</p>
      </div>
    </div>

    <div class="separador"></div>

    <Tarjeta titulo="Cuentas de acceso" subtitulo="Una cuenta por persona. Las contraseñas se guardan cifradas (bcrypt).">
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>Usuario</th><th>Nombre (como aparece al atender)</th><th>Cargo</th><th>DNI</th><th>Rol</th><th>Estado</th><th></th></tr></thead>
          <tbody>
            <tr v-for="u in usuarios" :key="u.id_usuario">
              <td class="codigo">{{ u.usuario }}</td>
              <td><strong>{{ u.nombre_empleado }}</strong></td>
              <td>{{ u.cargo }}</td>
              <td>{{ u.dni }}</td>
              <td>
                <select class="control control-chico rol-select" :value="u.rol" :disabled="u.id_usuario === yo" @change="cambiar(u, { rol: $event.target.value })">
                  <option value="DUENO">Administrador</option>
                  <option value="RECEPCIONISTA">Técnico</option>
                </select>
              </td>
              <td><Insignia :texto="u.activo ? 'ACTIVO' : 'INACTIVO'" /></td>
              <td class="acciones">
                <button class="boton boton-texto boton-chico" type="button" @click="abrirDatos(u)"><Icono nombre="editar" :tamano="16" /> Editar datos</button>
                <button class="boton boton-texto boton-chico" type="button" @click="abrirClave(u)"><Icono nombre="llave" :tamano="16" /> Contraseña</button>
                <button v-if="u.id_usuario !== yo" class="boton boton-chico" :class="u.activo ? 'boton-peligro' : 'boton-secundario'" type="button"
                        @click="cambiar(u, { activo: !u.activo })">{{ u.activo ? 'Desactivar' : 'Activar' }}</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </Tarjeta>

    <!-- Nuevo usuario -->
    <Modal :abierto="nuevo.abierto" titulo="Nuevo usuario" ancho="640px" @cerrar="nuevo.abierto = false">
      <form id="form-usuario" class="formulario" @submit.prevent="crear">
        <div class="campo"><label>Rol</label>
          <div class="segmentado">
            <button type="button" :class="{ activo: nuevo.rol === 'RECEPCIONISTA' }" @click="nuevo.rol = 'RECEPCIONISTA'">Técnico</button>
            <button type="button" :class="{ activo: nuevo.rol === 'DUENO' }" @click="nuevo.rol = 'DUENO'">Administrador</button>
          </div></div>

        <div class="campo"><label>Persona</label>
          <div class="segmentado">
            <button type="button" :class="{ activo: nuevo.modo === 'nueva' }" @click="nuevo.modo = 'nueva'">Registrar persona nueva</button>
            <button type="button" :class="{ activo: nuevo.modo === 'existente' }" :disabled="!empleadosSinCuenta.length" @click="nuevo.modo = 'existente'">Empleado ya registrado</button>
          </div></div>

        <div v-if="nuevo.modo === 'nueva'" class="formulario formulario-2">
          <div class="campo" style="grid-column: span 2"><label>Nombre completo (así aparecerá al atender)</label>
            <input v-model.trim="nuevo.empleado.nombre_empleado" class="control" maxlength="100" placeholder="Ej.: Carla Pinedo Ríos" required /></div>
          <div class="campo"><label>DNI</label><input v-model.trim="nuevo.empleado.dni" class="control" maxlength="8" inputmode="numeric" placeholder="8 dígitos" required /></div>
          <div class="campo"><label>Cargo</label><input v-model.trim="nuevo.empleado.cargo" class="control" maxlength="40" placeholder="Técnico de farmacia" required /></div>
        </div>
        <div v-else class="campo"><label>Empleado</label>
          <select v-model="nuevo.id_empleado" class="control" required>
            <option :value="null" disabled>Seleccione…</option>
            <option v-for="e in empleadosSinCuenta" :key="e.id_empleado" :value="e.id_empleado">{{ e.nombre_empleado }} · {{ e.cargo }}</option>
          </select></div>

        <div class="formulario formulario-2">
          <div class="campo"><label>Usuario para ingresar</label><input v-model.trim="nuevo.usuario" class="control" maxlength="30" pattern="[A-Za-z0-9._\-]+" placeholder="cpinedo" required /></div>
          <div class="campo"><label>Contraseña (mínimo 8 caracteres)</label><input v-model="nuevo.clave" class="control" type="password" minlength="8" autocomplete="new-password" required /></div>
        </div>
      </form>
      <template #pie>
        <button class="boton boton-secundario" type="button" @click="nuevo.abierto = false">Cancelar</button>
        <button class="boton" type="submit" form="form-usuario">Crear usuario</button>
      </template>
    </Modal>

    <!-- Editar nombre y cargo -->
    <Modal :abierto="!!datos.usuario" :titulo="`Datos de ${datos.usuario?.usuario ?? ''}`" @cerrar="datos.usuario = null">
      <form id="form-datos" class="formulario" @submit.prevent="guardarDatos">
        <div class="campo"><label>Nombre completo (así aparece al atender)</label><input v-model.trim="datos.nombre_empleado" class="control" maxlength="100" required /></div>
        <div class="campo"><label>Cargo</label><input v-model.trim="datos.cargo" class="control" maxlength="40" required /></div>
        <p class="ayuda">El cambio se ve en la cabecera y en las ventas nuevas. Si es tu propia cuenta, recarga la página para verlo arriba.</p>
      </form>
      <template #pie>
        <button class="boton boton-secundario" type="button" @click="datos.usuario = null">Cancelar</button>
        <button class="boton" type="submit" form="form-datos">Guardar</button>
      </template>
    </Modal>

    <!-- Contraseña -->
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
const vacio = () => ({ abierto: true, modo: 'nueva', rol: 'RECEPCIONISTA', id_empleado: null, usuario: '', clave: '',
  empleado: { nombre_empleado: '', dni: '', cargo: 'Técnico de farmacia' } });
const nuevo = reactive({ ...vacio(), abierto: false });
const datos = reactive({ usuario: null, nombre_empleado: '', cargo: '' });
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
  Object.assign(nuevo, vacio());
}

async function crear() {
  const cuerpo = { usuario: nuevo.usuario, clave: nuevo.clave, rol: nuevo.rol };
  if (nuevo.modo === 'nueva') cuerpo.empleado = { ...nuevo.empleado };
  else cuerpo.id_empleado = nuevo.id_empleado;
  try {
    const u = await usuariosApi.crear(cuerpo);
    avisos.exito(`Usuario ${u.usuario} creado para ${u.nombre_empleado}.`);
    nuevo.abierto = false;
    cargar();
  } catch (e) {
    avisos.error(e);
  }
}

async function cambiar(u, cambios) {
  try {
    await usuariosApi.actualizar(u.id_usuario, cambios);
    avisos.exito('Cuenta actualizada.');
  } catch (e) {
    avisos.error(e);
  }
  cargar();
}

function abrirDatos(u) {
  Object.assign(datos, { usuario: u, nombre_empleado: u.nombre_empleado, cargo: u.cargo });
}
async function guardarDatos() {
  try {
    await catalogoApi.actualizar('empleados', datos.usuario.id_empleado, { nombre_empleado: datos.nombre_empleado, cargo: datos.cargo });
    avisos.exito(`Datos de ${datos.nombre_empleado} actualizados.`);
    datos.usuario = null;
    cargar();
  } catch (e) {
    avisos.error(e);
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
.rol-select { width: 150px; }
.acciones { display: flex; gap: 6px; flex-wrap: wrap; }
.roles .rol { background: var(--superficie); border-radius: var(--radio); box-shadow: var(--sombra); padding: 14px 18px; }
.roles .rol p { margin: 8px 0 0; font-size: 13px; color: var(--gris); }
</style>
