import { createRouter, createWebHistory } from 'vue-router';
import { useSesion } from '@/stores/sesion';
import LayoutPrincipal from '@/components/layout/LayoutPrincipal.vue';

/*
 * meta.pantalla: clave que debe estar en usuario.pantallas (la envía el backend
 * según el rol). Si falta, la ruta no se abre.
 */
const routes = [
  { path: '/login', name: 'login', component: () => import('@/views/LoginView.vue'), meta: { publica: true } },
  {
    path: '/',
    component: LayoutPrincipal,
    children: [
      { path: '', redirect: { name: 'inicio' } },
      { path: 'inicio', name: 'inicio', component: () => import('@/views/InicioView.vue'), meta: { pantalla: 'inicio', titulo: 'Inicio' } },
      { path: 'productos', name: 'productos', component: () => import('@/views/ProductosView.vue'), meta: { pantalla: 'productos', titulo: 'Productos y lotes' } },
      { path: 'recepcion', name: 'recepcion', component: () => import('@/views/RecepcionView.vue'), meta: { pantalla: 'recepcion', titulo: 'Recepción' } },
      { path: 'ventas', name: 'ventas', component: () => import('@/views/VentasView.vue'), meta: { pantalla: 'ventas', titulo: 'Ventas' } },
      { path: 'movimientos', name: 'movimientos', component: () => import('@/views/MovimientosView.vue'), meta: { pantalla: 'kardex', titulo: 'Movimientos' } },
      { path: 'proveedores', name: 'proveedores', component: () => import('@/views/ProveedoresView.vue'), meta: { pantalla: 'proveedores', titulo: 'Proveedores' } },
      { path: 'promociones', name: 'promociones', component: () => import('@/views/PromocionesView.vue'), meta: { pantalla: 'promociones', titulo: 'Promociones' } },
      { path: 'reportes', name: 'reportes', component: () => import('@/views/ReportesView.vue'), meta: { pantalla: 'reportes', titulo: 'Reportes' } },
      { path: 'usuarios', name: 'usuarios', component: () => import('@/views/UsuariosView.vue'), meta: { pantalla: 'usuarios', titulo: 'Usuarios' } },
      { path: 'catalogo', name: 'catalogo', component: () => import('@/views/CatalogoView.vue'), meta: { pantalla: 'catalogo', titulo: 'Catálogo' } },
    ],
  },
  { path: '/:pathMatch(.*)*', redirect: { name: 'inicio' } },
];

const router = createRouter({
  history: createWebHistory('/app/'),
  routes,
  scrollBehavior: () => ({ top: 0 }),
});

router.beforeEach(async (to) => {
  const sesion = useSesion();
  const usuario = await sesion.verificar();

  if (to.meta.publica) {
    return usuario ? { name: 'inicio' } : true;
  }
  if (!usuario) {
    return { name: 'login', query: to.fullPath !== '/inicio' ? { volver: to.fullPath } : {} };
  }
  if (to.meta.pantalla && !sesion.puede(to.meta.pantalla)) {
    return { name: 'inicio' };
  }
  return true;
});

router.afterEach((to) => {
  document.title = to.meta.titulo ? `${to.meta.titulo} · Botica Brisas` : 'Botica Brisas';
});

export default router;
