<template>
  <div class="login">
    <section class="panel">
      <div class="marca">
        <svg width="34" height="34" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 2h6v7h7v6h-7v7H9v-7H2V9h7z" fill="#fff" /></svg>
        <span>BOTICA BRISAS</span>
      </div>
      <div>
        <h1>Gestión de inventario y ventas</h1>
        <p>Controla lotes, vencimientos, recepciones, ventas y ganancias de la botica en un solo lugar.</p>
      </div>
      <small>Tingo María · Perú</small>
    </section>

    <section class="formulario-login">
      <div class="tema"><InterruptorTema /></div>
      <form @submit.prevent="ingresar">
        <h2>Iniciar sesión</h2>
        <p class="texto-gris">Ingresa con tu usuario de la botica.</p>

        <div class="campo">
          <label for="usuario">Usuario</label>
          <input id="usuario" v-model.trim="usuario" class="control" autocomplete="username" required autofocus />
        </div>
        <div class="campo">
          <label for="clave">Contraseña</label>
          <input id="clave" v-model="clave" class="control" type="password" autocomplete="current-password" required />
        </div>

        <p v-if="error" class="aviso aviso-error">{{ error }}</p>

        <button class="boton" type="submit" :disabled="enviando">{{ enviando ? 'Ingresando…' : 'Ingresar' }}</button>

        <div v-if="cuentasPrueba" class="pruebas">
          <p>Cuentas de prueba</p>
          <button v-for="c in CUENTAS" :key="c.usuario" type="button" class="chip" @click="usar(c)">
            {{ c.usuario }} · {{ c.rol }}
          </button>
        </div>
      </form>
    </section>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useSesion } from '@/stores/sesion';
import InterruptorTema from '@/components/ui/InterruptorTema.vue';

const { entrar } = useSesion();
const router = useRouter();
const ruta = useRoute();

const usuario = ref('');
const clave = ref('');
const error = ref('');
const enviando = ref(false);

// Solo si VITE_CUENTAS_PRUEBA=si (ver frontend/.env.example)
const cuentasPrueba = import.meta.env.VITE_CUENTAS_PRUEBA === 'si';
const CUENTAS = [
  { usuario: 'duena', clave: 'Duena#2026', rol: 'Administrador' },
  { usuario: 'ltorres', clave: 'Torres#2026', rol: 'Técnico' },
  { usuario: 'mrios', clave: 'Rios#2026', rol: 'Técnico' },
];

function usar(c) {
  usuario.value = c.usuario;
  clave.value = c.clave;
  ingresar();
}

async function ingresar() {
  error.value = '';
  enviando.value = true;
  try {
    await entrar(usuario.value, clave.value);
    router.replace(ruta.query.volver || { name: 'inicio' });
  } catch (e) {
    error.value = e.message;
  } finally {
    enviando.value = false;
  }
}
</script>

<style scoped>
.login { display: grid; grid-template-columns: minmax(320px, 1fr) minmax(360px, 520px); min-height: 100vh; }
.panel {
  background: radial-gradient(700px 400px at 0% 100%, rgba(79, 214, 177, .18), transparent 60%), linear-gradient(160deg, var(--sidebar), var(--sidebar-2)); color: #fff; padding: 44px 56px;
  display: flex; flex-direction: column; justify-content: space-between;
}
.marca { display: flex; align-items: center; gap: 14px; font-weight: 700; font-size: 20px; }
.panel h1 { color: #fff; font-size: 38px; line-height: 1.15; max-width: 480px; font-weight: 600; }
.panel p { opacity: .85; font-size: 16px; max-width: 460px; line-height: 1.5; }
.panel small { opacity: .7; }
.formulario-login { position: relative; display: grid; place-items: center; padding: 40px; background: var(--fondo-decorado); }
form { width: 100%; max-width: 380px; display: flex; flex-direction: column; gap: 16px; background: var(--superficie); padding: 32px; border-radius: 16px; box-shadow: var(--sombra); }
.tema { position: absolute; top: 22px; right: 22px; }
form h2 { font-size: 24px; }
form > p { margin: -8px 0 4px; font-size: 14px; }
.pruebas { border-top: 1px solid var(--linea); padding-top: 14px; display: flex; flex-wrap: wrap; gap: 8px; }
.pruebas p { width: 100%; margin: 0; font-size: 12px; color: var(--gris); }
.pruebas .chip { border: 0; cursor: pointer; }
@media (max-width: 900px) { .login { grid-template-columns: 1fr; } .panel { padding: 30px; gap: 20px; } .panel h1 { font-size: 26px; } }
</style>
