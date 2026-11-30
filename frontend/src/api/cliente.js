import axios from 'axios';

/**
 * Cliente HTTP único para toda la aplicación.
 *
 * Sanctum en modo SPA: la sesión viaja en una cookie httpOnly y cada POST, PUT o
 * DELETE lleva el encabezado X-XSRF-TOKEN (axios lo toma solo de la cookie
 * XSRF-TOKEN). Antes de la primera escritura se pide /sanctum/csrf-cookie.
 *
 * Todos los errores se convierten en un ErrorApi con el "mensaje" que envía el
 * backend (el de PostgreSQL cuando una regla de negocio rechaza la operación).
 */
export class ErrorApi extends Error {
  constructor(mensaje, estado = 0, datos = null) {
    super(mensaje);
    this.estado = estado;
    this.datos = datos;
    this.errores = datos?.errores ?? null;
    this.linea = datos?.linea ?? null;
  }
}

const cliente = axios.create({
  baseURL: '/',
  withCredentials: true,
  withXSRFToken: true,
  headers: { Accept: 'application/json' },
});

let csrfListo = false;
export async function asegurarCsrf(forzar = false) {
  if (!csrfListo || forzar) {
    await cliente.get('/sanctum/csrf-cookie');
    csrfListo = true;
  }
}

cliente.interceptors.request.use(async (config) => {
  if (['post', 'put', 'patch', 'delete'].includes(config.method)) {
    await asegurarCsrf();
  }
  return config;
});

let alExpirarSesion = () => {};
export function cuandoExpireLaSesion(fn) {
  alExpirarSesion = fn;
}

cliente.interceptors.response.use(
  (respuesta) => respuesta.data,
  async (error) => {
    const { response, config } = error;

    // Token CSRF vencido: se renueva y se reintenta una sola vez.
    if (response?.status === 419 && !config._reintento) {
      config._reintento = true;
      await asegurarCsrf(true);
      return cliente(config);
    }
    if (response?.status === 401 && !config.url.includes('/auth/')) {
      alExpirarSesion();
    }

    const mensaje = response
      ? response.data?.mensaje ?? `Error ${response.status} en la petición.`
      : 'No hay conexión con el servidor. Verifique que el backend esté encendido (php artisan serve).';
    return Promise.reject(new ErrorApi(mensaje, response?.status ?? 0, response?.data ?? null));
  },
);

export default cliente;
