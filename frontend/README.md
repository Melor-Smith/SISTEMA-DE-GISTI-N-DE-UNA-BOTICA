# Botica Brisas – Frontend (Vue 3 + Vite)

Aplicación web de la botica. Consume la API de Laravel (`../backend`) y sigue el diseño de los prototipos de Figma (`../prototipos`).

## Cómo abrirla

**Uso normal (una sola URL):**

```bash
cd frontend
npm install
npm run build          # compila hacia backend/public/recursos-app
cd ../backend
php artisan serve      # abrir http://localhost:8000
```

`http://localhost:8000` lleva directo al login. Cada vez que cambies algo del frontend, vuelve a ejecutar `npm run build`.

**Mientras programas (recarga automática):**

```bash
# terminal 1
cd backend && php artisan serve
# terminal 2
cd frontend && npm run dev      # abrir http://localhost:5173/app/
```

Vite reenvía `/api` y `/sanctum` a Laravel, así la sesión y el token CSRF funcionan igual que en producción.

La foto de la portada del login es `src/assets/portada-login.jpg` (farmacéutica atendiendo en el mostrador, tomada del modelo de diseño). Para cambiarla, reemplaza ese archivo y vuelve a compilar.

## Organización

```
src/
├── api/                  Acceso a la API
│   ├── cliente.js          axios: cookie de sesión, CSRF, errores → ErrorApi(mensaje)
│   └── index.js            una función por ruta del backend, agrupadas por módulo
├── stores/               Estado compartido
│   ├── sesion.js           usuario, rol y pantallas permitidas
│   └── notificaciones.js   avisos flotantes
├── router/index.js       Rutas /app/... y guardias por rol
├── components/
│   ├── layout/             LayoutPrincipal, BarraLateral (menú por rol), Cabecera
│   ├── ui/                 Tarjeta, Insignia, Kpi, Modal, GraficoBarras, Icono, Notificaciones
│   ├── ventas/             DetalleVenta
│   └── recepcion/          TablaLineasRecepcion
├── views/                Una vista por pantalla
├── utils/formato.js      Moneda (S/), fechas, porcentajes y exportación a CSV
└── estilos/base.css      Colores y estilos del prototipo
```

## Pantallas por rol

| Pantalla | Técnico | Administrador |
|---|---|---|
| Inicio | Alertas de stock, lotes por vencer y promociones vigentes | Además: inventario, ventas y ganancia del año y gráfico mensual |
| Productos y lotes | Consulta | Además: costos, margen, crear y editar productos |
| Recepción | Registrar compras (lote existente o nuevo) y dar de alta proveedores | Igual |
| Ventas | Registrar ventas (las promociones se aplican solas) y ver **sus ventas del día** | Todas las ventas, filtros por fecha y anular con motivo |
| Movimientos | Kárdex por lote, bajas y ajustes | Además: devoluciones al proveedor y valorización |
| Reportes | — | Mensual, anual, por producto, por promoción, historial de precios, exportar CSV y cerrar mes |
| Promociones | — | Crear y cancelar |
| Proveedores | — | Directorio, compras y alta de proveedores |
| Catálogo | — | Categorías, laboratorios, ubicaciones y empleados |
| Usuarios | — | Crear cuentas, cambiar rol, activar o desactivar y cambiar contraseña |

El menú se arma con las pantallas que envía el backend para cada rol. Si alguien intenta abrir una pantalla que no le corresponde, vuelve al inicio, y PostgreSQL rechaza igual cualquier operación no permitida.

## Tema claro y oscuro

El interruptor sol/luna de la cabecera (y del login) cambia entre los dos temas. La elección se guarda en el navegador y, la primera vez, sigue la preferencia del sistema.

- `estilos/base.css` define las dos paletas sobre las mismas variables (`--superficie`, `--titulo`, `--primario`…). El modo oscuro se activa con `<html data-tema="oscuro">`.
- Los componentes solo usan variables, nunca colores fijos.
- En estilos `scoped`, las reglas propias del modo oscuro se escriben como `:root[data-tema='oscuro'] .clase { … }`. **No** uses `:global(:root[…]) .clase`: Vue descarta la parte `.clase` y la regla termina aplicándose a toda la página.
- Las tendencias de los indicadores («↓ 8,6 % Nov vs Oct») se calculan con los datos reales de `v_ganancia_mensual` (`tendenciaMensual` en `utils/formato.js`).

## Reglas de diseño del código

- **Las reglas de negocio no se repiten aquí.** El precio, la promoción, el stock, el costo y la ganancia los calcula la base de datos. El frontend envía la venta con `precio_unitario` vacío, salvo que el técnico escriba un descuento manual, y luego muestra lo que guardó la base.
- **Los errores del backend se muestran tal cual.** Por ejemplo: «RN-08: el lote 1 tiene 0 unidades…». Si el error es de una línea de la venta o de la recepción, se indica cuál.
- **Montos en soles** con `Intl.NumberFormat('es-PE')`, como en los prototipos (`S/ 2,880.15`).
