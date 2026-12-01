<template>
  <div class="login" :style="{ '--portada': `url(${portada})` }">
    <div class="fondo" aria-hidden="true"></div>
    <div class="tema"><InterruptorTema /></div>

    <main class="centro">
      <header class="marca">
        <h1>
          <svg width="40" height="40" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 2h6v7h7v6h-7v7H9v-7H2V9h7z" fill="#fff" /></svg>
          BOTICA BRISAS
        </h1>
        <span class="lugar">Tingo María · Perú</span>
      </header>

      <form class="tarjeta-login" @submit.prevent="ingresar">
        <h2>Iniciar sesión</h2>
        <p class="sub">Ingresa con tu usuario de la botica.</p>

        <div class="campo">
          <label for="usuario">Usuario</label>
          <div class="con-icono">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" /><circle cx="12" cy="7" r="4" />
            </svg>
            <input id="usuario" v-model.trim="usuario" class="control" autocomplete="username" required autofocus />
          </div>
        </div>
        <div class="campo">
          <label for="clave">Contraseña</label>
          <div class="con-icono">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
              <rect x="4" y="11" width="16" height="10" rx="2" /><path d="M8 11V7a4 4 0 0 1 8 0v4" />
            </svg>
            <input id="clave" v-model="clave" class="control" :type="verClave ? 'text' : 'password'" autocomplete="current-password" required />
            <button type="button" class="ver" :aria-label="verClave ? 'Ocultar contraseña' : 'Mostrar contraseña'" @click="verClave = !verClave">
              {{ verClave ? 'Ocultar' : 'Ver' }}
            </button>
          </div>
        </div>

        <p v-if="error" class="aviso aviso-error">{{ error }}</p>

        <button class="boton ingresar" type="submit" :disabled="enviando">
          {{ enviando ? 'Ingresando…' : 'Ingresar' }}
          <svg v-if="!enviando" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4" /><path d="m10 17 5-5-5-5" /><path d="M15 12H3" />
          </svg>
        </button>
      </form>

      <footer class="pie">© {{ anio }} Botica Brisas · Cuidamos de tu bienestar</footer>
    </main>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useSesion } from '@/stores/sesion';
import InterruptorTema from '@/components/ui/InterruptorTema.vue';
// Foto de portada: farmacéutica atendiendo en el mostrador (modelo de diseño del login).
// Para cambiarla, reemplace src/assets/portada-login.jpg y vuelva a compilar.
import portada from '@/assets/portada-login.jpg';

const { entrar } = useSesion();
const router = useRouter();
const ruta = useRoute();

const usuario = ref('');
const clave = ref('');
const verClave = ref(false);
const error = ref('');
const enviando = ref(false);
const anio = new Date().getFullYear();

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
.login { position: relative; min-height: 100vh; overflow: hidden; display: grid; place-items: center; padding: 32px 20px; }
/* La foto se ve nítida (como el modelo); solo se oscurece el centro, donde va el texto */
.fondo {
  position: absolute; inset: 0; z-index: 0;
  background:
    radial-gradient(560px 460px at 50% 46%, rgba(4, 30, 28, 0.62), rgba(4, 30, 28, 0) 100%),
    linear-gradient(180deg, rgba(4, 34, 30, 0.30), rgba(4, 26, 24, 0.50)),
    var(--portada) center / cover no-repeat;
  animation: acercar 24s ease-in-out infinite alternate;
}
:root[data-tema='oscuro'] .fondo {
  background:
    radial-gradient(560px 460px at 50% 46%, rgba(3, 18, 17, 0.70), rgba(3, 18, 17, 0) 100%),
    linear-gradient(180deg, rgba(3, 20, 19, 0.55), rgba(3, 16, 15, 0.72)),
    var(--portada) center / cover no-repeat;
}
@keyframes acercar { from { transform: scale(1); } to { transform: scale(1.05); } }
.tema { position: absolute; top: 22px; right: 22px; z-index: 2; }
.centro { position: relative; z-index: 1; width: 100%; max-width: 420px; display: flex; flex-direction: column; align-items: center; gap: 26px; animation: subir .6s ease-out; }
@keyframes subir { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }

.marca { text-align: center; color: #fff; }
.marca h1 {
  display: flex; align-items: center; justify-content: center; gap: 14px; color: #fff; font-size: 40px; font-weight: 700; letter-spacing: .02em;
  text-shadow: 0 4px 24px rgba(0, 0, 0, .45);
}
.lugar {
  display: inline-block; margin-top: 10px; padding: 5px 14px; border-radius: 999px; font-size: 13px; font-weight: 600; color: #fff;
  background: rgba(255, 255, 255, .16); border: 1px solid rgba(255, 255, 255, .25); backdrop-filter: blur(6px);
}

/* Tarjeta de vidrio: oscura en el tema oscuro, clara en el tema claro */
.tarjeta-login {
  width: 100%; display: flex; flex-direction: column; gap: 16px; padding: 28px 28px 30px; border-radius: 18px;
  background: rgba(255, 255, 255, 0.86); border: 1px solid rgba(255, 255, 255, 0.6);
  backdrop-filter: blur(16px) saturate(1.2); box-shadow: 0 24px 60px rgba(0, 0, 0, 0.35);
}
:root[data-tema='oscuro'] .tarjeta-login {
  background: rgba(10, 26, 24, 0.58); border-color: rgba(143, 227, 199, 0.22);
  box-shadow: 0 24px 60px rgba(0, 0, 0, 0.5), 0 0 40px rgba(31, 163, 134, 0.12);
}
.tarjeta-login h2 { font-size: 24px; }
.sub { margin: -10px 0 2px; font-size: 14px; color: var(--gris); }
.con-icono { position: relative; display: flex; align-items: center; }
.con-icono > svg { position: absolute; left: 12px; color: var(--gris); pointer-events: none; }
.con-icono .control { padding-left: 40px; padding-right: 64px; height: 44px; }
.ver {
  position: absolute; right: 8px; border: 0; background: transparent; color: var(--primario-texto); font-size: 12px; font-weight: 600;
  cursor: pointer; padding: 6px 8px; border-radius: 6px;
}
.ver:hover { background: var(--fila-activa); }
.ingresar { height: 46px; font-size: 15px; margin-top: 4px; }
.pie { color: rgba(255, 255, 255, .7); font-size: 12px; text-shadow: 0 1px 6px rgba(0, 0, 0, .5); }

@media (max-width: 520px) {
  .marca h1 { font-size: 30px; }
}
@media (prefers-reduced-motion: reduce) { .fondo { animation: none; } }
</style>
