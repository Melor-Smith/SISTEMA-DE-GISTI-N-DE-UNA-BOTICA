# Sistema de gestión de una botica – Botica Brisas

Proyecto del curso **Diseño de Base de Datos** (FIIS – UNAS, ciclo IV): base de datos de inventario y ventas en PostgreSQL 18, backend en Laravel 12 y aplicación web en Vue 3.

## Abrir el sistema

Requisitos: Docker Desktop, PHP 8.2+ con `pdo_pgsql`, Composer y Node.js.

```bash
# 1. Base de datos en Docker (la primera vez: copiar .env.example a .env y poner claves)
docker compose up -d                             # contenedor botica-brisas-db, puerto 5435

# 2. Aplicación web
cd frontend && npm install && npm run build      # compila la aplicación web

# 3. Backend (la primera vez: copiar backend/.env.example a backend/.env y completarlo)
cd ../backend && composer install
php artisan botica:claves                        # contraseñas de las cuentas de prueba
php artisan serve                                # abrir http://localhost:8000
```

| Dirección | Qué es |
|---|---|
| http://localhost:8000 | La aplicación de la botica (login, ventas, inventario, reportes…) |
| http://localhost:8000/api-info | Página técnica: estado de la API, rutas y probador |

## Contenido

| Carpeta | Qué hay |
|---|---|
| `db/` | Scripts de la base de datos (versión 5.1) y baterías de pruebas. |
| `backend/` | API REST en Laravel 12 con arquitectura por capas. Ver [backend/README.md](backend/README.md). |
| `frontend/` | Aplicación web en Vue 3 basada en los prototipos. Ver [frontend/README.md](frontend/README.md). |
| `informe/` | Informe del curso (`Informe_Botica_Brisas_v5.docx` y `.pdf`). |
| `diagramas/` | Diagramas E-R (por área y consolidado) y diagramas de flujo de los disparadores. |
| `prototipos/` | Pantallas de Figma de la aplicación web (material del sistema, fuera del informe). |
| `referencias/` | Entregable 2 anterior (versión 4). |

## Base de datos

### Scripts

| Script | Contenido |
|---|---|
| `01_tablas.sql` | 17 tablas, restricciones, disparadores y el procedimiento `sp_cerrar_mes` |
| `02_datos.sql` | Datos de prueba de agosto a noviembre de 2026 |
| `03_vistas.sql` | 10 vistas (stock, kárdex, valorización, ganancias, promociones) |
| `04_roles.sql` | Roles `rol_dueno` (administrador), `rol_recepcionista` (técnico) y el usuario de conexión `app_web` |
| `05_pruebas.sql` | Pruebas del equipo (no forma parte de la carga) |
| `06_mejoras.sql` | Versión 5.1: corrige los 7 puntos de mejora de la sección 9.3 del informe y agrega los permisos que necesita el rol técnico |
| `07_tecnico.sql` | Versión 5.2: rol Técnico (bajas, ajustes y proveedores) y seguridad por filas: el técnico solo ve sus ventas del día |
| `pruebas_informe.sql` | 42 pruebas, cada una dentro de `BEGIN … ROLLBACK` (no forma parte de la carga) |

### Cómo crearla con Docker (recomendado)

1. Copia `.env.example` como `.env` en esta carpeta y completa sus claves. `APP_WEB_PASSWORD` debe ser igual a `DB_PASSWORD` de `backend/.env`.
2. Ejecuta `docker compose up -d`.

La primera vez el contenedor **`botica-brisas-db`** (PostgreSQL 18) crea la base `botica_brisas` y hace lo siguiente:

- Fija la zona horaria en America/Lima.
- Ejecuta 01 → 02 → 03 → 04 → 06 → 07.
- Pone la clave de `app_web`.

Los datos quedan en el volumen `botica-brisas_datos_botica`.

| Comando | Qué hace |
|---|---|
| `docker compose up -d` | Enciende el contenedor |
| `docker compose stop` | Lo apaga y conserva los datos |
| `docker compose down -v` | Lo elimina **y borra los datos**. La próxima vez se recarga desde los scripts |
| `docker exec -it botica-brisas-db psql -U postgres -d botica_brisas` | Consola SQL dentro del contenedor |
| `docker exec botica-brisas-db psql -U postgres -d botica_brisas -f /scripts/pruebas_informe.sql` | Corre la batería de pruebas (los scripts de `db/` están en `/scripts`) |

En **Git Bash**, antes de esos comandos ejecuta `export MSYS_NO_PATHCONV=1`. Si no, Git Bash convierte `/scripts` en una ruta de Windows y el archivo no se encuentra. En PowerShell o CMD no hace falta.

Para verla en **pgAdmin**, registra un servidor con:

- **Host:** `localhost`
- **Puerto:** `5435`
- **Usuario:** `postgres`
- **Contraseña:** `POSTGRES_PASSWORD` del `.env`

### Cómo crearla en un PostgreSQL instalado (sin Docker)

Conectado como `postgres` (psql o pgAdmin):

```sql
CREATE DATABASE botica_brisas ENCODING 'UTF8';
ALTER DATABASE botica_brisas SET timezone TO 'America/Lima';
```

Luego, en ese orden. El 05 se omite porque es de pruebas:

```bash
psql -U postgres -d botica_brisas -v ON_ERROR_STOP=1 -f db/01_tablas.sql
psql -U postgres -d botica_brisas -v ON_ERROR_STOP=1 -f db/02_datos.sql
psql -U postgres -d botica_brisas -v ON_ERROR_STOP=1 -f db/03_vistas.sql
psql -U postgres -d botica_brisas -v ON_ERROR_STOP=1 -f db/04_roles.sql
psql -U postgres -d botica_brisas -v ON_ERROR_STOP=1 -f db/06_mejoras.sql
psql -U postgres -d botica_brisas -v ON_ERROR_STOP=1 -f db/07_tecnico.sql
```

En Windows, antes de ejecutar psql, usa `set PGCLIENTENCODING=UTF8` para que las tildes se carguen bien. Después cambia en `backend/.env` el puerto (`DB_PORT=5432`) y la clave de `app_web`.

Resultado esperado: **18 tablas, 10 vistas, 18 disparadores y 6 políticas de seguridad por filas**.

### Mejoras de la versión 5.1 (`06_mejoras.sql`)

| | Mejora |
|---|---|
| M1 | El precio escrito a mano debe estar entre el costo y el precio de lista |
| M2 | No se agregan líneas a una venta de un mes cerrado |
| M3 | La fecha de la venta la pone la base (`now()`) y no puede ser futura |
| M4 | El historial de precios guarda qué empleado hizo el cambio |
| M5 | Todo movimiento de inventario lleva motivo |
| M6 | `v_ganancia_promocion` ya no pierde las promociones con ventas anuladas |
| M7 | Los cambios de vencimiento quedan en `historial_vencimiento` |
| P1, P2 | El técnico puede registrar lotes nuevos y leer el precio aplicado en cada venta |

## Backend

```bash
cd backend
composer install
cp .env.example .env           # completar DB_PASSWORD (usuario app_web)
php artisan key:generate
php artisan botica:claves      # contraseñas reales para las cuentas de prueba
php artisan serve              # http://localhost:8000
```

Pruebas automáticas: `composer test`. Usan una copia (`botica_brisas_test`) y nunca la base real.

### Roles

| Rol | Valor en `usuario.rol` | Rol de PostgreSQL | Qué hace |
|---|---|---|---|
| **Administrador** | `DUENO` | `rol_dueno` | Ve todas las ventas y todos los reportes (ganancias, valorización, cierres); crea usuarios y les asigna rol; precios, promociones, anulaciones y devoluciones al proveedor |
| **Técnico** | `RECEPCIONISTA` | `rol_recepcionista` | Registra las entregas (ventas) y las compras (recepciones); consulta productos, stock y kárdex; registra bajas, ajustes y proveedores. Solo ve **sus ventas del día** y no ve costos ni ganancias |

PostgreSQL hace cumplir estos permisos con `GRANT`, disparadores y seguridad por filas (`07_tecnico.sql`), no solo la aplicación.

### Usuarios de prueba

| Usuario | Contraseña | Rol |
|---|---|---|
| `administradora` | `Admin#2026` | Administrador |
| `ltorres` | `Torres#2026` | Técnico |
| `mrios` | `Rios#2026` | Técnico |

Son solo para desarrollo: cámbialas antes de cargar datos reales.
