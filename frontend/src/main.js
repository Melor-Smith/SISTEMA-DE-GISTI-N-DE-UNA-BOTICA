import { createApp } from 'vue';
import App from './App.vue';
import router from './router';
import { cuandoExpireLaSesion } from './api/cliente';
import { useSesion } from './stores/sesion';
import './estilos/base.css';

// Si el backend responde 401 (sesión vencida o cuenta desactivada), se vuelve al login.
cuandoExpireLaSesion(() => {
  useSesion().limpiar();
  if (router.currentRoute.value.name !== 'login') {
    router.push({ name: 'login' });
  }
});

createApp(App).use(router).mount('#app');
