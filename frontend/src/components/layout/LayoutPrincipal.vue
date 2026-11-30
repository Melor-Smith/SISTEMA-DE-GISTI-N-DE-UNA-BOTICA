<template>
  <div class="contenedor" :class="{ 'menu-abierto': menuAbierto }">
    <BarraLateral @navegar="menuAbierto = false" />
    <div class="principal">
      <Cabecera @alternar-menu="menuAbierto = !menuAbierto" />
      <main>
        <RouterView v-slot="{ Component }">
          <Transition name="desvanecer" mode="out-in">
            <component :is="Component" />
          </Transition>
        </RouterView>
      </main>
    </div>
    <div v-if="menuAbierto" class="velo" @click="menuAbierto = false"></div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import BarraLateral from './BarraLateral.vue';
import Cabecera from './Cabecera.vue';

const menuAbierto = ref(false);
</script>

<style scoped>
.contenedor { display: flex; min-height: 100vh; }
.principal { flex: 1; min-width: 0; display: flex; flex-direction: column; }
main { flex: 1; }
.velo { display: none; }
.desvanecer-enter-active, .desvanecer-leave-active { transition: opacity .12s; }
.desvanecer-enter-from, .desvanecer-leave-to { opacity: 0; }
@media (max-width: 900px) {
  .velo { display: block; position: fixed; inset: 0; background: rgba(0, 0, 0, .35); z-index: 30; }
}
</style>
