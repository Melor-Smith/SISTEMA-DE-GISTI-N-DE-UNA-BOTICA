<template>
  <Teleport to="body">
    <div v-if="abierto" class="fondo" @mousedown.self="$emit('cerrar')">
      <div class="modal" :style="{ maxWidth: ancho }" role="dialog" aria-modal="true">
        <header>
          <h2>{{ titulo }}</h2>
          <button class="boton boton-texto" type="button" aria-label="Cerrar" @click="$emit('cerrar')">
            <Icono nombre="cerrar" />
          </button>
        </header>
        <div class="contenido"><slot /></div>
        <footer v-if="$slots.pie"><slot name="pie" /></footer>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { onBeforeUnmount, onMounted } from 'vue';
import Icono from './Icono.vue';

defineProps({ abierto: Boolean, titulo: String, ancho: { type: String, default: '560px' } });
const emit = defineEmits(['cerrar']);

const alPulsar = (e) => { if (e.key === 'Escape') emit('cerrar'); };
onMounted(() => window.addEventListener('keydown', alPulsar));
onBeforeUnmount(() => window.removeEventListener('keydown', alPulsar));
</script>

<style scoped>
@keyframes abrir { from { opacity: 0; transform: translateY(8px) scale(.98); } to { opacity: 1; transform: none; } }
.fondo { position: fixed; inset: 0; background: rgba(5, 20, 18, 0.55); backdrop-filter: blur(3px); display: grid; place-items: center; z-index: 50; padding: 20px; }
.modal { background: var(--superficie-alta); border-radius: 14px; width: 100%; box-shadow: var(--sombra-flotante); animation: abrir .2s ease-out; max-height: 92vh; display: flex; flex-direction: column; }
header { display: flex; justify-content: space-between; align-items: center; padding: 18px 22px 8px; }
header h2 { font-size: 18px; }
.contenido { padding: 8px 22px 18px; overflow-y: auto; }
footer { display: flex; justify-content: flex-end; gap: 10px; padding: 14px 22px; border-top: 1px solid var(--linea); }
</style>
