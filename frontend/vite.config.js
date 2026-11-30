import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';
import { fileURLToPath, URL } from 'node:url';

/*
 * Rutas de la aplicación: siempre /app/... (lo usa el enrutador de Vue).
 *
 * - Desarrollo (npm run dev, puerto 5173): la app se abre en http://localhost:5173/app/
 *   y las llamadas a /api y /sanctum se reenvían a Laravel (puerto 8000), así el
 *   navegador las ve en el mismo origen y la cookie de sesión y el CSRF funcionan.
 *
 * - Compilado (npm run build): los archivos van a backend/public/recursos-app y
 *   Laravel entrega la página en http://localhost:8000/app/... La carpeta compilada
 *   no se llama "app" a propósito: si existiera public/app, el servidor de PHP
 *   (php artisan serve) respondería él mismo a /app y a /app/login con un 404.
 */
export default defineConfig(({ command }) => ({
  plugins: [vue()],
  base: command === 'build' ? '/recursos-app/' : '/app/',
  resolve: {
    alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) },
  },
  server: {
    port: 5173,
    proxy: {
      '/api': 'http://127.0.0.1:8000',
      '/sanctum': 'http://127.0.0.1:8000',
    },
  },
  build: {
    outDir: '../backend/public/recursos-app',
    emptyOutDir: true,
  },
}));
