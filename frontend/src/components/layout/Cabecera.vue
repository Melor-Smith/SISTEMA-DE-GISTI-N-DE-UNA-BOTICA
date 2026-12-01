<template>
  <header class="cabecera">
    <button class="boton boton-texto solo-movil" type="button" aria-label="Menú" @click="$emit('alternar-menu')">
      <Icono nombre="menu" />
    </button>
    <span class="titulo">BOTICA BRISAS - Gestión de Inventario y Ventas</span>
    <InterruptorTema />

    <div class="usuario" @click="abierto = !abierto">
      <div class="avatar">{{ iniciales }}</div>
      <div class="datos">
        <strong>{{ usuario?.nombre }}</strong>
        <small>{{ detalle }}</small>
      </div>
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6" /></svg>

      <div v-if="abierto" class="menu" @click.stop>
        <p><strong>{{ usuario?.usuario }}</strong><br /><span>{{ usuario?.rol_etiqueta }}</span></p>
        <button type="button" @click="cerrarSesion"><Icono nombre="salir" :tamano="18" /> Cerrar sesión</button>
      </div>
    </div>
  </header>
</template>

<script setup>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import Icono from '@/components/ui/Icono.vue';
import InterruptorTema from '@/components/ui/InterruptorTema.vue';
import { useSesion } from '@/stores/sesion';

defineEmits(['alternar-menu']);
const { estado, salir } = useSesion();
const router = useRouter();
const abierto = ref(false);

const usuario = computed(() => estado.usuario);
// "Técnico de farmacia" o "Administradora" ya dicen el rol: no se repite ("Administradora · Administrador").
const detalle = computed(() => {
  const cargo = usuario.value?.cargo || '';
  const rol = usuario.value?.rol_etiqueta || '';
  return !cargo || cargo.toLowerCase().startsWith(rol.toLowerCase()) ? cargo || rol : `${cargo} · ${rol}`;
});
const iniciales = computed(() =>
  (usuario.value?.nombre || '?').split(' ').filter(Boolean).slice(0, 2).map((p) => p[0]).join('').toUpperCase(),
);

async function cerrarSesion() {
  abierto.value = false;
  await salir();
  router.push({ name: 'login' });
}
</script>

<style scoped>
.cabecera {
  height: 64px; background: var(--cabecera-bg); backdrop-filter: blur(12px); border-bottom: 1px solid var(--linea); display: flex; align-items: center;
  padding: 0 28px; gap: 18px; position: sticky; top: 0; z-index: 20;
}
.titulo { flex: 1; font-size: 15px; color: var(--titulo); }
.usuario { display: flex; align-items: center; gap: 12px; cursor: pointer; position: relative; color: var(--gris); }
.avatar {
  width: 38px; height: 38px; border-radius: 50%; background: var(--fila-activa); color: var(--primario);
  display: grid; place-items: center; font-weight: 700; font-size: 14px;
}
.datos { display: flex; flex-direction: column; line-height: 1.25; }
.datos strong { color: var(--titulo); font-size: 13.5px; font-weight: 600; }
.datos small { font-size: 11.5px; }
.menu {
  position: absolute; right: 0; top: 52px; background: var(--superficie-alta); border-radius: 10px; box-shadow: var(--sombra-flotante);
  min-width: 210px; padding: 12px; cursor: default;
}
.menu p { margin: 0 0 10px; font-size: 13px; color: var(--titulo); }
.menu p span { color: var(--gris); font-size: 12px; }
.menu button {
  width: 100%; display: flex; gap: 8px; align-items: center; border: 0; background: var(--error-bg); color: var(--error);
  padding: 9px 10px; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 13px;
}
.solo-movil { display: none; }
@media (max-width: 900px) { .solo-movil { display: inline-flex; } .titulo { font-size: 13px; } .datos { display: none; } }
</style>
