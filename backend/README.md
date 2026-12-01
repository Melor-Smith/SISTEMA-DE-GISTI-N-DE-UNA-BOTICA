# Botica Brisas – Backend (Laravel 12)

API REST de inventario y ventas de la Botica Brisas sobre la base de datos PostgreSQL 18 del proyecto (carpeta `../db`).

## Principio: la base de datos manda

Las reglas de negocio ya están en PostgreSQL: disparadores, `CHECK`, `UNIQUE`, vistas y permisos por rol. El backend **no las vuelve a programar**:

- El stock (`lote.stock_actual`) y el costo promedio (`producto.costo_promedio`) solo los cambian los disparadores. El backend nunca hace `UPDATE` sobre ellos.
- Al vender, cada línea se inserta con `precio_unitario = NULL`. El disparador pone el precio de lista o la promoción vigente, congela el costo y descuenta el stock. Solo se envía un precio si el técnico escribe un descuento manual, y la base lo limita entre el costo y el precio de lista.
- Las ganancias salen siempre de las vistas (`v_ganancia_venta`, `v_ganancia_mensual`, `v_ganancia_anual`, `v_ganancia_promocion`).
- Las ventas no se borran: se anulan. Los meses se cierran con `CALL sp_cerrar_mes(...)`.
- Cuando PostgreSQL rechaza algo, el usuario recibe el mensaje de la base (por ejemplo, `RN-08: el lote 1 tiene 0 unidades y se intenta vender 5`).

## Arquitectura por capas

```
HTTP (frontend SPA)
   │
   ▼
┌───────────────────────────────────────────────────────────────┐
│ Capa de presentación      app/Http                            │
│  Controllers/Api   reciben la petición y devuelven JSON       │
│  Requests          validan forma y tipos (no reglas de negocio)│
│  Middleware        VerificarRol (rol:DUENO), CuentaActiva     │
└───────────────────────────────────────────────────────────────┘
   │
   ▼
┌───────────────────────────────────────────────────────────────┐
│ Capa de servicios (aplicación)   app/Services                 │
│  Abre una transacción con el rol del usuario y coordina los   │
│  repositorios (por ejemplo, venta + todas sus líneas juntas). │
└───────────────────────────────────────────────────────────────┘
   │
   ▼
┌───────────────────────────────────────────────────────────────┐
│ Capa de acceso a datos   app/Repositories                     │
│  SQL parametrizado ($1, ?) sobre tablas y vistas.             │
└───────────────────────────────────────────────────────────────┘
   │
   ▼
┌───────────────────────────────────────────────────────────────┐
│ Soporte   app/Support/BaseDatos                               │
│  ContextoBaseDatos: BEGIN; SET LOCAL ROLE …; set_config(…)    │
│  TraductorErroresBD: errores de PostgreSQL → JSON             │
└───────────────────────────────────────────────────────────────┘
   │
   ▼
PostgreSQL 18 (reglas de negocio, disparadores, vistas, permisos)
```

| Carpeta | Contenido |
|---|---|
| `app/Http/Controllers/Api` | `AuthController`, `InicioController`, `CatalogoController`, `ProductoController` (productos y lotes), `VentaController`, `RecepcionController` (recepciones y movimientos), `PromocionController`, `UsuarioController`, `ReporteController` (reportes y cierres) |
| `app/Http/Requests` | Validación de entrada de cada operación |
| `app/Http/Middleware` | `VerificarRol`, `CuentaActiva` |
| `app/Services` | Un servicio por módulo |
| `app/Repositories` | Un repositorio por módulo, con el SQL |
| `app/Support/BaseDatos` | `ContextoBaseDatos` y `TraductorErroresBD` |
| `app/Enums/Rol.php` | Roles `DUENO` (Administrador) y `RECEPCIONISTA` (Técnico) |
| `app/Models/Usuario.php` | Solo para la autenticación de Laravel (tabla `usuario`) |
| `app/Console/Commands` | `botica:claves` y `botica:crear-bd-pruebas` |

No se usan migraciones ni Eloquent para los datos: la estructura la definen los scripts `db/01` a `db/06`.

## Roles y seguridad

| Rol en la app | Valor en `usuario.rol` | Rol de PostgreSQL | Puede |
|---|---|---|---|
| Administrador | `DUENO` | `rol_dueno` | Todo: catálogo, precios, promociones, movimientos, anulaciones, usuarios, reportes y cierres |
| Técnico | `RECEPCIONISTA` | `rol_recepcionista` | Registrar ventas (entregas) y recepciones (compras), bajas, ajustes y proveedores; consultar stock, lotes, kárdex y promociones. Solo ve sus ventas del día (seguridad por filas, `db/07_tecnico.sql`). No ve costos ni ganancias |

- La aplicación se conecta como **`app_web`**: un usuario `NOINHERIT` que, sin rol, solo puede leer la tabla `usuario` para el login.
- En **cada transacción** ejecuta `SET LOCAL ROLE rol_dueno` o `SET LOCAL ROLE rol_recepcionista`, según el rol de la cuenta. Usa `SET LOCAL` y no `SET`, para que una conexión reutilizada no herede el rol. Así es PostgreSQL quien rechaza lo que el rol no puede hacer, aunque la aplicación tenga un error.
- También fija `botica.id_empleado` con el empleado de la sesión. Los disparadores de historial lo usan para registrar quién cambió un precio o un vencimiento.
- **Contraseñas** con bcrypt. El login responde el mismo mensaje si el usuario no existe, está inactivo o la clave no coincide. Hay un máximo de 6 intentos por minuto.
- **Sesión** con cookie `httpOnly` (Laravel Sanctum en modo SPA) y protección **CSRF**. Si el administrador desactiva una cuenta, su sesión se cierra en la siguiente petición.
- **Consultas siempre parametrizadas.** Los nombres de tablas y columnas salen de listas fijas del código.
- **Ningún secreto en el repositorio**: todo va en `.env`.

## Requisitos

- PHP 8.2 o superior con `pdo_pgsql` (XAMPP sirve) y Composer
- PostgreSQL 18 con la base `botica_brisas`. Lo más simple es el contenedor de Docker: `docker compose up -d` en la raíz, que la deja en `localhost:5435`. También sirve un PostgreSQL instalado, cargado con `db/01` a `db/04` y `db/06` (ver el README de la raíz)

## Instalación

```bash
cd backend
composer install
cp .env.example .env          # en Windows: copy .env.example .env
php artisan key:generate
```

Completa en `.env` la contraseña de `app_web` (`DB_PASSWORD`). Para cambiarla en PostgreSQL:

```sql
ALTER ROLE app_web PASSWORD 'una-clave-larga-y-aleatoria';
```

Pon contraseñas reales a las cuentas de prueba. Los hashes de `02_datos.sql` son de ejemplo:

```bash
php artisan botica:claves
```

Levanta el servidor:

```bash
php artisan serve             # http://localhost:8000
```

Prueba de salud: `GET http://localhost:8000/api/salud`.

Además de la API, Laravel sirve:

- `/` y `/app/...`: la aplicación web de `../frontend`, una vez compilada con `npm run build`.
- `/api-info`: una página técnica con el estado de la API, las rutas por rol y un probador (este último solo con `APP_ENV=local`).

### Usuarios de prueba

| Usuario | Contraseña | Rol |
|---|---|---|
| `administradora` | `Admin#2026` | Administrador |
| `ltorres` | `Torres#2026` | Técnico |
| `mrios` | `Rios#2026` | Técnico |

Son solo para desarrollo: cámbialas antes de usar datos reales (`PUT /api/usuarios/{id}/clave` o `php artisan botica:claves --usuario=administradora=OtraClave123`).

## Cómo se conecta el frontend

1. `GET /sanctum/csrf-cookie` con `credentials: 'include'`. Deja la cookie `XSRF-TOKEN`.
2. `POST /api/auth/login` con `{ "usuario", "clave" }` y el encabezado `X-XSRF-TOKEN` (el valor de esa cookie). Axios lo envía solo con `withCredentials: true` y `withXSRFToken: true`.
3. Las demás peticiones van con `credentials: 'include'`. Las de tipo `POST`, `PUT` y `DELETE` llevan además `X-XSRF-TOKEN`.

El origen del frontend se configura en `.env` con `FRONTEND_URL` (CORS) y `SANCTUM_STATEFUL_DOMAINS`. Por defecto es `http://localhost:5173` (Vite).

## Formato de errores

Todos los errores son JSON con un campo `mensaje` que se puede mostrar al usuario tal cual:

```json
{ "mensaje": "RN-08: el lote 1 tiene 0 unidades y se intenta vender 5",
  "codigo": "P0001", "detalle": "RN-08: el lote 1 tiene 0 unidades…", "linea": 2 }
```

| Estado | Cuándo |
|---|---|
| 401 | Sin sesión o cuenta desactivada |
| 403 | El rol no puede hacer esa operación (lo detecta la aplicación o PostgreSQL) |
| 404 | Recurso inexistente |
| 409 | Duplicado (`UNIQUE`): comprobante, factura de compra, usuario… |
| 419 | Falta el token CSRF o la sesión expiró |
| 422 | Validación de entrada (`errores` por campo) o regla de la base (`RAISE EXCEPTION`, `CHECK`) |
| 429 | Demasiados intentos de login |

- `linea` indica qué línea de una venta o recepción falló. En ese caso no se guarda nada.
- `restriccion` trae el nombre de la restricción de la base cuando aplica.

## Rutas (prefijo `/api`)

**Públicas**

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/salud` | Estado del servicio y zona horaria de la base |
| POST | `/auth/login` | Inicio de sesión |

**Con sesión (Administrador y Técnico)**

| Método | Ruta | Descripción |
|---|---|---|
| POST | `/auth/logout` | Cerrar sesión |
| GET | `/auth/sesion` | Usuario, rol, nombre, cargo y pantallas permitidas |
| GET | `/inicio` | Alertas de stock, lotes por vencer y promociones vigentes. El Administrador recibe además el inventario y las ganancias del año |
| GET | `/catalogo` | Categorías, laboratorios, ubicaciones, proveedores y empleados (para formularios) |
| GET | `/productos?q=&id_categoria=&id_ubicacion=` | Catálogo con stock y estado. El costo solo se muestra al Administrador |
| GET | `/productos/{id}` | Producto con sus lotes |
| GET | `/lotes?q=` | Buscar lotes (para el kárdex) |
| GET | `/lotes/vendibles?q=` | Lotes con stock y sin vencer. `sugerido = true` marca el que vence antes |
| GET | `/lotes/{codigo_lote}/kardex` | Kárdex del lote (por ejemplo, `PAR500-L2401`) |
| GET | `/ventas?desde=&hasta=&estado=` | Ventas con total (el Técnico recibe solo las suyas del día) |
| GET | `/ventas/siguiente-numero?tipo=BOLETA` | Número sugerido de comprobante |
| GET | `/ventas/{id}` | Venta con sus líneas (precio de lista, precio cobrado y promoción) |
| POST | `/ventas` | Registrar venta (una transacción) |
| GET | `/recepciones` | Recepciones con total |
| GET | `/recepciones/{id}` | Recepción con sus líneas |
| POST | `/recepciones` | Registrar recepción (lote existente o nuevo). Devuelve `avisos_precio` si un precio subió |
| GET | `/promociones/vigentes` | Promociones de hoy |
| POST | `/movimientos` | Bajas y ajustes `ENTRADA`/`SALIDA`, con motivo. La devolución al proveedor solo la acepta la base para el Administrador |
| POST | `/proveedores` | Alta de proveedor (`ruc`, `razon_social`) |

**Solo Administrador**

| Método | Ruta | Descripción |
|---|---|---|
| GET, POST | `/catalogo/{entidad}` | `categorias`, `laboratorios`, `ubicaciones`, `proveedores` o `empleados` |
| PUT | `/catalogo/{entidad}/{id}` | Editar un registro del catálogo |
| POST | `/productos` | Crear producto |
| PUT | `/productos/{id}` | Editar producto. El precio queda en el historial; `costo_promedio` está prohibido |
| GET | `/productos/{id}/precios` | Historial de precios del producto |
| PUT | `/lotes/{id}/vencimiento` | Corregir un vencimiento (queda en el historial) |
| POST | `/ventas/{id}/anular` | Anular con `{ "motivo" }` |
| GET | `/recepciones/{id}/devolvibles` | Lotes de la recepción y cuánto se puede devolver |
| GET | `/movimientos` | Historial de bajas, devoluciones y ajustes |
| GET, POST | `/promociones` | Listar y crear (`categorias` y/o `productos`) |
| PUT | `/promociones/{id}` | Cambiar nombre o fecha de fin |
| POST | `/promociones/{id}/cancelar` | Cancelar |
| GET, POST | `/usuarios` | Cuentas de usuario |
| PUT | `/usuarios/{id}` | Cambiar `rol` o `activo` |
| PUT | `/usuarios/{id}/clave` | Restablecer contraseña |
| GET | `/reportes/mensual?anio=` | Ganancia por mes (`CERRADO` o `ABIERTO`) |
| GET | `/reportes/anual` | Ganancia por año |
| GET | `/reportes/productos?desde=&hasta=` | Ganancia por producto |
| GET | `/reportes/promociones` | Resultado de cada promoción |
| GET | `/reportes/ventas?desde=&hasta=` | Ganancia de cada línea de venta |
| GET | `/reportes/valorizacion` | Valorización con `alertas` (`MARGEN BAJO`, `PRECIO BAJO EL COSTO`) |
| GET | `/reportes/proveedores` | Directorio con recepciones e importe comprado |
| GET | `/reportes/historial-precios` | Cambios de precio con su origen y responsable |
| GET | `/reportes/historial-vencimientos` | Cambios de vencimiento |
| GET | `/cierres` | Meses cerrados |
| GET | `/cierres/vista-previa?anio=&mes=` | Lo que se guardaría al cerrar |
| POST | `/cierres` | Cerrar mes `{ "anio", "mes" }` (no se puede deshacer) |

### Ejemplos de cuerpo

```json
// POST /api/ventas
{ "tipo_comprobante": "BOLETA", "numero_comprobante": "B001-000216", "documento_cliente": null,
  "lineas": [ { "id_lote": 2, "cantidad": 2 },
              { "id_lote": 3, "cantidad": 1, "precio_unitario": 15.00 } ] }

// POST /api/recepciones
{ "id_proveedor": 1, "numero_documento": "F001-005200", "fecha_recepcion": "2026-12-02",
  "lineas": [ { "id_lote": 7, "cantidad_recibida": 10, "costo_unitario": 28.00 },
              { "id_producto": 8, "numero_lote": "OM5000", "fecha_vencimiento": "2028-06-30",
                "cantidad_recibida": 20, "costo_unitario": 13.50 } ] }

// POST /api/movimientos
{ "id_lote": 12, "tipo_movimiento": "DEVOLUCION", "id_recepcion": 3, "cantidad": 1, "motivo": "Sobre roto" }

// POST /api/promociones
{ "nombre": "Día de la Madre 2027", "tipo_descuento": "PORCENTAJE", "valor": 25,
  "fecha_inicio": "2027-05-01", "fecha_fin": "2027-05-10", "categorias": [6, 7], "productos": [] }
```

## Pruebas automáticas

```bash
composer test
```

Recrea la base **`botica_brisas_test`** desde los scripts de `../db`, con el superusuario configurado en `DB_ADMIN_*`, y corre 35 pruebas de PHPUnit. Cubren:

- Inicio de sesión y roles.
- Ventas: precio de lista y promoción, `RN-08`, precio manual, factura sin RUC, comprobante repetido y anulación.
- Recepciones con lote nuevo y aviso de precio.
- Permisos de la aplicación y de PostgreSQL.
- Movimientos, promociones, usuarios, cierre de mes, reportes e historial de precios.

Las pruebas registran ventas y recepciones de verdad, por eso **nunca corren contra `botica_brisas`**. Por seguridad, el comando solo acepta bases cuyo nombre termine en `_test`.

## Notas

- La zona horaria es `America/Lima` en la aplicación y en la base. Las fechas de venta y de movimiento las pone PostgreSQL (`DEFAULT now()`).
- La sesión y la caché usan archivos (`storage/`), así que no se crean tablas en la base.
- Si más adelante se usa Docker, el contenedor se conectaría a PostgreSQL por `host.docker.internal`. Para eso hay que agregar en `pg_hba.conf` una regla `scram-sha-256` para la red de Docker.
