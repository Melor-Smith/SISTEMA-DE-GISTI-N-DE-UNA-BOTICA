import api from './cliente';

/*
 * Funciones de la API agrupadas por módulo. Cada una corresponde a una ruta
 * de backend/routes/api.php (ver backend/README.md).
 */

export const sesionApi = {
  entrar: (usuario, clave) => api.post('/api/auth/login', { usuario, clave }),
  salir: () => api.post('/api/auth/logout'),
  actual: () => api.get('/api/auth/sesion'),
};

export const inicioApi = {
  resumen: () => api.get('/api/inicio'),
};

export const catalogoApi = {
  todo: () => api.get('/api/catalogo'),
  listar: (entidad) => api.get(`/api/catalogo/${entidad}`),
  crear: (entidad, datos) => api.post(`/api/catalogo/${entidad}`, datos),
  actualizar: (entidad, id, datos) => api.put(`/api/catalogo/${entidad}/${id}`, datos),
};

export const proveedoresApi = {
  crear: (datos) => api.post('/api/proveedores', datos),
};

export const productosApi = {
  listar: (filtros = {}) => api.get('/api/productos', { params: filtros }),
  detalle: (id) => api.get(`/api/productos/${id}`),
  crear: (datos) => api.post('/api/productos', datos),
  actualizar: (id, datos) => api.put(`/api/productos/${id}`, datos),
  precios: (id) => api.get(`/api/productos/${id}/precios`),
};

export const lotesApi = {
  buscar: (q) => api.get('/api/lotes', { params: { q } }),
  vendibles: (q) => api.get('/api/lotes/vendibles', { params: { q } }),
  kardex: (codigoLote) => api.get(`/api/lotes/${encodeURIComponent(codigoLote)}/kardex`),
  cambiarVencimiento: (id, fecha) => api.put(`/api/lotes/${id}/vencimiento`, { fecha_vencimiento: fecha }),
};

export const ventasApi = {
  listar: (filtros = {}) => api.get('/api/ventas', { params: filtros }),
  detalle: (id) => api.get(`/api/ventas/${id}`),
  siguienteNumero: (tipo) => api.get('/api/ventas/siguiente-numero', { params: { tipo } }),
  registrar: (datos) => api.post('/api/ventas', datos),
  anular: (id, motivo) => api.post(`/api/ventas/${id}/anular`, { motivo }),
};

export const recepcionesApi = {
  listar: () => api.get('/api/recepciones'),
  detalle: (id) => api.get(`/api/recepciones/${id}`),
  registrar: (datos) => api.post('/api/recepciones', datos),
  devolvibles: (id) => api.get(`/api/recepciones/${id}/devolvibles`),
};

export const movimientosApi = {
  listar: (idLote) => api.get('/api/movimientos', { params: { id_lote: idLote } }),
  registrar: (datos) => api.post('/api/movimientos', datos),
};

export const promocionesApi = {
  vigentes: () => api.get('/api/promociones/vigentes'),
  listar: () => api.get('/api/promociones'),
  crear: (datos) => api.post('/api/promociones', datos),
  actualizar: (id, datos) => api.put(`/api/promociones/${id}`, datos),
  cancelar: (id) => api.post(`/api/promociones/${id}/cancelar`),
};

export const usuariosApi = {
  listar: () => api.get('/api/usuarios'),
  crear: (datos) => api.post('/api/usuarios', datos),
  actualizar: (id, datos) => api.put(`/api/usuarios/${id}`, datos),
  cambiarClave: (id, clave) => api.put(`/api/usuarios/${id}/clave`, { clave }),
};

export const reportesApi = {
  mensual: (anio) => api.get('/api/reportes/mensual', { params: { anio } }),
  anual: () => api.get('/api/reportes/anual'),
  productos: (filtros = {}) => api.get('/api/reportes/productos', { params: filtros }),
  promociones: () => api.get('/api/reportes/promociones'),
  ventas: (filtros = {}) => api.get('/api/reportes/ventas', { params: filtros }),
  valorizacion: () => api.get('/api/reportes/valorizacion'),
  proveedores: () => api.get('/api/reportes/proveedores'),
  historialPrecios: () => api.get('/api/reportes/historial-precios'),
  historialVencimientos: () => api.get('/api/reportes/historial-vencimientos'),
  cierres: () => api.get('/api/cierres'),
  vistaPreviaCierre: (anio, mes) => api.get('/api/cierres/vista-previa', { params: { anio, mes } }),
  cerrarMes: (anio, mes) => api.post('/api/cierres', { anio, mes }),
};
