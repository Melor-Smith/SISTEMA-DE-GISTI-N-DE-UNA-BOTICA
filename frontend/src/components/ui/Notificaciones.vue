<template>
  <div class="pila" aria-live="polite">
    <TransitionGroup name="aparecer">
      <div v-for="n in estado.lista" :key="n.id" class="notificacion" :class="n.tipo">
        <Icono :nombre="n.tipo === 'exito' ? 'check' : n.tipo === 'error' ? 'alerta' : 'info'" :tamano="18" />
        <span>{{ n.texto }}</span>
        <button type="button" aria-label="Cerrar" @click="cerrar(n.id)"><Icono nombre="cerrar" :tamano="16" /></button>
      </div>
    </TransitionGroup>
  </div>
</template>

<script setup>
import Icono from './Icono.vue';
import { useNotificaciones } from '@/stores/notificaciones';

const { estado, cerrar } = useNotificaciones();
</script>

<style scoped>
.pila { position: fixed; top: 18px; right: 18px; z-index: 100; display: flex; flex-direction: column; gap: 10px; max-width: 420px; }
.notificacion {
  display: flex; gap: 10px; align-items: flex-start; padding: 12px 14px; border-radius: 10px;
  background: var(--superficie-alta); box-shadow: var(--sombra-flotante); font-size: 13.5px; border-left: 4px solid var(--primario);
}
.notificacion span { flex: 1; color: var(--titulo); line-height: 1.4; }
.notificacion.exito { border-color: var(--ok); color: var(--ok); }
.notificacion.error { border-color: var(--error); color: var(--error); }
.notificacion button { border: 0; background: transparent; cursor: pointer; color: var(--gris); padding: 0; }
.aparecer-enter-active, .aparecer-leave-active { transition: all .2s; }
.aparecer-enter-from, .aparecer-leave-to { opacity: 0; transform: translateX(20px); }
</style>
