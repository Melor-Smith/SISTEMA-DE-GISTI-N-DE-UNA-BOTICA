import { computed, reactive } from 'vue';
import { sesionApi } from '@/api';

/**
 * Sesión del usuario: quién es, su rol y qué pantallas puede abrir.
 * Las pantallas las decide el backend (Rol::pantallas()); el frontend solo
 * oculta lo que no corresponde: PostgreSQL rechaza igual cualquier intento.
 */
const estado = reactive({
  usuario: null,
  verificada: false,
});

export function useSesion() {
  const esAdministrador = computed(() => estado.usuario?.rol === 'DUENO');

  async function verificar() {
    if (estado.verificada) return estado.usuario;
    try {
      estado.usuario = await sesionApi.actual();
    } catch {
      estado.usuario = null;
    }
    estado.verificada = true;
    return estado.usuario;
  }

  async function entrar(usuario, clave) {
    estado.usuario = await sesionApi.entrar(usuario, clave);
    estado.verificada = true;
    return estado.usuario;
  }

  async function salir() {
    try {
      await sesionApi.salir();
    } finally {
      limpiar();
    }
  }

  function limpiar() {
    estado.usuario = null;
    estado.verificada = true;
  }

  const puede = (pantalla) => !!estado.usuario?.pantallas?.includes(pantalla);

  return { estado, esAdministrador, verificar, entrar, salir, limpiar, puede };
}
