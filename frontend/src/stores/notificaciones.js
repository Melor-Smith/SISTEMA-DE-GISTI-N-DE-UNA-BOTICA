import { reactive } from 'vue';

/** Avisos flotantes (éxito, error, información). */
const estado = reactive({ lista: [] });
let siguienteId = 1;

export function useNotificaciones() {
  function avisar(texto, tipo = 'info', duracion = 5000) {
    const id = siguienteId++;
    estado.lista.push({ id, texto, tipo });
    if (duracion) setTimeout(() => cerrar(id), duracion);
  }

  function cerrar(id) {
    const i = estado.lista.findIndex((n) => n.id === id);
    if (i >= 0) estado.lista.splice(i, 1);
  }

  return {
    estado,
    cerrar,
    exito: (t) => avisar(t, 'exito'),
    error: (t) => avisar(t instanceof Error ? t.message : t, 'error', 8000),
    info: (t) => avisar(t, 'info'),
  };
}
