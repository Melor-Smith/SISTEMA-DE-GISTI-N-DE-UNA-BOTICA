import { ref } from 'vue';

/**
 * Tema claro / oscuro. Se guarda en localStorage y se aplica con
 * <html data-tema="oscuro">. La primera vez sigue la preferencia del sistema.
 * (index.html lo aplica antes de cargar Vue para evitar un destello blanco.)
 */
const CLAVE = 'botica-tema';
const tema = ref(document.documentElement.dataset.tema === 'oscuro' ? 'oscuro' : 'claro');

function aplicar(valor, animar = true) {
  const raiz = document.documentElement;
  if (animar) {
    raiz.classList.add('cambiando-tema');
    setTimeout(() => raiz.classList.remove('cambiando-tema'), 400);
  }
  if (valor === 'oscuro') raiz.dataset.tema = 'oscuro';
  else delete raiz.dataset.tema;
  tema.value = valor;
  localStorage.setItem(CLAVE, valor);
}

export function useTema() {
  return {
    tema,
    esOscuro: () => tema.value === 'oscuro',
    cambiar: (valor) => aplicar(valor),
    alternar: () => aplicar(tema.value === 'oscuro' ? 'claro' : 'oscuro'),
  };
}
