<template>
  <div class="interruptor" role="group" aria-label="Tema de la aplicación">
    <span class="deslizador" :class="{ derecha: tema === 'oscuro' }"></span>
    <button type="button" :class="{ activo: tema === 'claro' }" title="Modo claro" aria-label="Modo claro" @click="cambiar('claro')">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
        <circle cx="12" cy="12" r="4" /><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
      </svg>
    </button>
    <button type="button" :class="{ activo: tema === 'oscuro' }" title="Modo oscuro" aria-label="Modo oscuro" @click="cambiar('oscuro')">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
        <path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z" />
      </svg>
    </button>
  </div>
</template>

<script setup>
import { useTema } from '@/stores/tema';

const { tema, cambiar } = useTema();
</script>

<style scoped>
.interruptor {
  position: relative; display: inline-flex; padding: 3px; gap: 2px; border-radius: 999px;
  background: var(--segmentado-bg); border: 1px solid var(--linea);
}
.deslizador {
  position: absolute; top: 3px; left: 3px; width: 32px; height: 28px; border-radius: 999px;
  background: var(--segmentado-activo); box-shadow: var(--sombra); transition: transform .3s cubic-bezier(.4, 1.4, .5, 1);
}
.deslizador.derecha { transform: translateX(34px); box-shadow: var(--brillo); }
button {
  position: relative; z-index: 1; width: 32px; height: 28px; border: 0; background: transparent; border-radius: 999px;
  display: grid; place-items: center; cursor: pointer; color: var(--gris); transition: color .2s;
}
button.activo { color: var(--primario-texto); }
</style>
