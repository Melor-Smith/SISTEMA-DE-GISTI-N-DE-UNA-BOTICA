<template>
  <aside class="barra">
    <div class="marca">
      <svg width="26" height="26" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 2h6v7h7v6h-7v7H9v-7H2V9h7z" fill="#fff" /></svg>
      <span>BOTICA BRISAS</span>
    </div>
    <p class="subtitulo">GESTIÓN FARMACÉUTICA</p>

    <nav>
      <template v-for="grupo in gruposVisibles" :key="grupo.titulo">
        <p v-if="grupo.titulo" class="grupo">{{ grupo.titulo }}</p>
        <RouterLink v-for="item in grupo.items" :key="item.ruta" :to="{ name: item.ruta }" class="enlace"
                    active-class="activo" @click="$emit('navegar')">
          <Icono :nombre="item.icono" />
          <span>{{ item.texto }}</span>
        </RouterLink>
      </template>
    </nav>

    <footer>
      <strong>BOTICA BRISAS</strong>
      <span>Cuidamos de tu bienestar</span>
      <small>Perú · Moneda: S/</small>
    </footer>
  </aside>
</template>

<script setup>
import { computed } from 'vue';
import Icono from '@/components/ui/Icono.vue';
import { useSesion } from '@/stores/sesion';

defineEmits(['navegar']);
const { puede } = useSesion();

// Cada opción se muestra solo si el rol tiene esa pantalla (la decide el backend).
const GRUPOS = [
  { titulo: null, items: [
    { ruta: 'inicio', texto: 'Inicio', icono: 'inicio', pantalla: 'inicio' },
    { ruta: 'productos', texto: 'Productos y Lotes', icono: 'productos', pantalla: 'productos' },
    { ruta: 'recepcion', texto: 'Recepción', icono: 'recepcion', pantalla: 'recepcion' },
    { ruta: 'ventas', texto: 'Ventas', icono: 'ventas', pantalla: 'ventas' },
    { ruta: 'movimientos', texto: 'Movimientos', icono: 'movimientos', pantalla: 'kardex' },
  ] },
  { titulo: 'ADMINISTRACIÓN', items: [
    { ruta: 'reportes', texto: 'Reportes', icono: 'reportes', pantalla: 'reportes' },
    { ruta: 'promociones', texto: 'Promociones', icono: 'promociones', pantalla: 'promociones' },
    { ruta: 'proveedores', texto: 'Proveedores', icono: 'proveedores', pantalla: 'proveedores' },
    { ruta: 'catalogo', texto: 'Catálogo', icono: 'catalogo', pantalla: 'catalogo' },
    { ruta: 'usuarios', texto: 'Usuarios', icono: 'usuarios', pantalla: 'usuarios' },
  ] },
];

const gruposVisibles = computed(() =>
  GRUPOS.map((g) => ({ ...g, items: g.items.filter((i) => puede(i.pantalla)) })).filter((g) => g.items.length),
);
</script>

<style scoped>
.barra {
  width: 240px; flex-shrink: 0; background: linear-gradient(180deg, var(--sidebar), var(--sidebar-2)); color: #fff; border-right: 1px solid var(--borde-tarjeta); display: flex; flex-direction: column;
  padding: 26px 16px 22px; position: sticky; top: 0; height: 100vh; overflow-y: auto; z-index: 40;
}
.marca { display: flex; align-items: center; gap: 12px; font-weight: 700; font-size: 17px; padding: 0 8px; }
.subtitulo { font-size: 10.5px; letter-spacing: .06em; opacity: .8; margin: 22px 8px 18px; }
nav { display: flex; flex-direction: column; gap: 4px; flex: 1; }
.grupo { font-size: 10.5px; letter-spacing: .08em; opacity: .55; margin: 18px 12px 6px; }
.enlace {
  display: flex; align-items: center; gap: 14px; padding: 11px 14px; border-radius: 10px;
  color: rgba(255, 255, 255, .9); text-decoration: none; font-size: 15px; transition: background .15s;
}
.enlace:hover { background: rgba(255, 255, 255, .08); }
.enlace.activo { background: var(--nav-activo); color: #fff; font-weight: 600; box-shadow: inset 3px 0 0 #8fe3c7; }
:root[data-tema='oscuro'] .enlace.activo { box-shadow: inset 3px 0 0 #4fd6b1, 0 0 20px rgba(31, 163, 134, .25); }
footer { border-top: 1px solid rgba(255, 255, 255, .18); padding: 16px 8px 0; display: flex; flex-direction: column; gap: 6px; font-size: 12px; }
footer strong { font-size: 12.5px; }
footer span { opacity: .8; }
footer small { opacity: .65; font-size: 11px; }
@media (max-width: 900px) {
  .barra { position: fixed; left: 0; transform: translateX(-100%); transition: transform .2s; }
  .menu-abierto .barra { transform: none; }
}
</style>
