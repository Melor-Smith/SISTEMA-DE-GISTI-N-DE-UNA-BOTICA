<template>
  <section class="tarjeta">
    <header v-if="titulo || $slots.acciones" class="tarjeta-cabecera">
      <div>
        <h2>{{ titulo }}</h2>
        <p v-if="subtitulo">{{ subtitulo }}</p>
      </div>
      <div class="tarjeta-acciones"><slot name="acciones" /></div>
    </header>
    <slot />
  </section>
</template>

<script setup>
defineProps({ titulo: String, subtitulo: String });
</script>

<style scoped>
.tarjeta {
  background: var(--superficie); border-radius: var(--radio); box-shadow: var(--sombra); padding: 20px 22px; min-width: 0;
  transition: box-shadow .25s;
}
:root[data-tema='oscuro'] .tarjeta {
  background: linear-gradient(180deg, rgba(255, 255, 255, 0.025), rgba(255, 255, 255, 0) 40%), var(--superficie);
}
.tarjeta-cabecera { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 16px; }
.tarjeta-cabecera h2 { font-size: 17px; font-weight: 600; }
.tarjeta-cabecera p { margin: 4px 0 0; font-size: 12.5px; color: var(--gris); }
.tarjeta-acciones { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
</style>
