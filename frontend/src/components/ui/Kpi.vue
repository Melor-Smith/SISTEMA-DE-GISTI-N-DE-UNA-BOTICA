<template>
  <div class="kpi" :class="{ destacado }">
    <span class="etiqueta">{{ etiqueta }}</span>
    <strong :class="{ verde: destacado }">{{ valor }}</strong>
    <span v-if="detalle" class="detalle" :class="{ verde: destacado }">{{ detalle }}</span>
  </div>
</template>

<script setup>
defineProps({ etiqueta: String, valor: [String, Number], detalle: String, destacado: Boolean });
</script>

<style scoped>
.kpi { background: var(--tarjeta); border-radius: var(--radio); box-shadow: var(--sombra); padding: 18px 20px; display: flex; flex-direction: column; gap: 6px; }
.kpi.destacado { border-left: 3px solid var(--primario); }
.etiqueta { font-size: 13px; color: var(--gris); }
strong { font-size: 26px; font-weight: 600; color: var(--titulo); letter-spacing: -0.01em; }
.detalle { font-size: 12px; color: var(--gris); }
.verde { color: var(--primario); }
</style>
