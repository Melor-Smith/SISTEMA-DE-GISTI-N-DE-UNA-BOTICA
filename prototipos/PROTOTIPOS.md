# Prototipos de la app web — Botica Brisas

Fuente: archivo de Figma del equipo (página "Page 1", 7 pantallas de 1440 × 900).
Las capturas están en esta misma carpeta (`01_inicio.png` … `07_reportes.png`).

> **Para el agente:** estas pantallas definen el **aspecto** y la **distribución**.
> Los **números** que se ven son de relleno (algunos son de la versión 4 de la base y otros
> inventados): en la app TODO dato sale de la base de datos v5 (tablas y vistas indicadas abajo).
> Donde el prototipo y la base no coinciden, manda la base. Las brechas están listadas
> al final de cada pantalla y en la sección "Pantallas que faltan".

---

## 1. Estilo visual (design tokens)

Colores muestreados de las capturas (aproximados, ±2 en cada canal):

| Token | Hex | Uso |
|---|---|---|
| `--color-sidebar` | `#0F5C5C` | Fondo de la barra lateral |
| `--color-nav-activo` | `#2A8C82` | Ítem de menú seleccionado (fondo, esquinas redondeadas) |
| `--color-primario` | `#1B7F79` | Botones principales, barras "Ingresos", códigos/enlaces, montos de ganancia |
| `--color-secundario` | `#93CDB9` | Barras "Ganancias" de los gráficos |
| `--color-fondo` | `#F4F7F6` | Fondo de la página |
| `--color-tarjeta` | `#FFFFFF` | Tarjetas y tablas |
| `--color-cabecera-tabla` | `#F8FAF9` | Encabezado de tablas |
| `--color-fila-activa` | `#EFF8F5` | Fila seleccionada / avisos informativos |
| `--color-titulo` | `#183838` | Títulos y texto principal |
| `--badge-ok-bg` | `#EAF6EE` | NORMAL, CORRECTO, EMITIDA, RECEPCIÓN, VENTA (texto verde) |
| `--badge-alerta-bg` | `#FFF3DC` | STOCK BAJO, MARGEN BAJO, DEVOLUCIÓN, unidades por vencer (texto ámbar) |
| `--badge-error-bg` | `#FDECEC` | AGOTADO, BAJA, PRECIO BAJO EL COSTO (texto rojo) |

- Tipografía: sans-serif tipo **Inter** (títulos de página ~28 px semibold; títulos de tarjeta ~17 px semibold; tablas 13 px; etiquetas de columna 11 px gris).
- Tarjetas blancas con radio ~12 px, sin borde marcado, separadas 20–24 px.
- Badges: texto en mayúsculas 11 px, fondo pastel, radio ~4 px.
- Botón secundario/peligro: borde de color y fondo blanco ("Anular Venta" en rojo, "+ Baja" en verde).
- Montos siempre con `S/` y 2 decimales, separador de miles con coma (`S/ 2,880.15`).

## 2. Estructura común (todas las pantallas)

- **Barra lateral fija (240 px):** logo (cruz + "BOTICA BRISAS"), subtítulo "GESTIÓN FARMACÉUTICA", menú con íconos: Inicio · Productos y Lotes · Recepción · Ventas · Movimientos · Reportes · Proveedores. Pie: "BOTICA BRISAS / Cuidamos de tu bienestar / Perú · Moneda: S/".
- **Cabecera (64 px):** título "BOTICA BRISAS - Gestión de Inventario y Ventas"; a la derecha, avatar + nombre + cargo del usuario y un menú desplegable (agregar: "Cerrar sesión").
- **Contenido:** título de página + subtítulo gris, luego tarjetas.
- **Menú según rol** (la base lo exige, el prototipo aún no lo muestra):
  - RECEPCIONISTA: Inicio, Productos y Lotes, Recepción, Ventas, Movimientos (solo el kárdex).
  - DUEÑO: todo, más las pantallas nuevas de la sección 10.
- En la cabecera, el cargo sale de `empleado.cargo` del usuario logueado (no fijo "Químico Farmacéutico").

---

## 3. `01_inicio.png` — Inicio (resumen)

| Bloque | Contenido | Fuente en la base |
|---|---|---|
| 4 tarjetas KPI | Inventario (Costo), Inventario (Venta), Ventas Totales del año, Ganancia Real + % margen | `SUM(valor_costo)`, `SUM(valor_venta)` de `v_valorizacion_producto`; ingresos, ganancia y margen de `v_ganancia_anual` (año actual) |
| Alertas de Stock | código, producto, stock, badge AGOTADO / STOCK BAJO, contador "N PRODUCTOS" | `v_stock_producto WHERE estado <> 'NORMAL'` (usar `stock_vendible`) |
| Lotes por Vencer | código de lote, producto, fecha, badge "N und" | `v_lotes_por_vencer ORDER BY fecha_vencimiento` |
| Gráfico de barras | Ingresos vs Ganancias por mes del año | `v_ganancia_mensual WHERE anio = año actual` |

**Ajustes:** la RECEPCIONISTA no ve las 4 tarjetas de dinero ni el gráfico (no tiene permiso a esas vistas): para ella el Inicio muestra solo Alertas de Stock, Lotes por Vencer y **Promociones vigentes** (`v_promociones_vigentes`).

## 4. `02_productos_lotes.png` — Productos y Lotes

- Barra: buscador (código o producto), filtros Categoría y Ubicación, botón **+ Nuevo Producto** (solo DUEÑO).
- Tabla "Catálogo de productos": Código (enlace), Producto (nombre + concentración), Categoría, Ubicación (zona - estante), Reg. Sanitario, Precio Venta, Stock, Mín., Estado (badge). Fila clicada queda resaltada.
- Tarjeta inferior "Lotes de <producto>": cada lote con código `PRODUCTO-LOTE` y unidades disponibles, más total.
- Fuente: `producto` + `categoria` + `ubicacion` + `v_stock_producto`; lotes de `lote` del producto elegido.

**Ajustes:**
- Registro sanitario es obligatorio y único en la base: nunca mostrar "—".
- En la tarjeta de lotes mostrar también **fecha de vencimiento** y marcar los vencidos.
- Solo DUEÑO: columnas extra Costo prom. y Margen objetivo, y botón Editar (precio_venta, stock_mínimo, margen_objetivo, ubicación…). Nunca editar costo_promedio.

## 5. `03_recepcion.png` — Recepción de mercadería

- Tarjeta "Datos de la Recepción": Proveedor (select "RUC - Razón social"), N° Documento (formato `F001-004512`), Fecha de Recepción, Responsable (empleado logueado, solo lectura).
- Tarjeta "Detalle de Lotes Recibidos": Código Lote, Producto, Vencimiento, Cantidad, Costo Unitario, Subtotal; contador "N lotes".
- Pie: aviso "Los lotes se incorporarán al stock al guardar la recepción.", Total Compra, botón **Guardar Recepción**.
- Al guardar: INSERT `recepcion` + `lote` (si es nuevo) + `detalle_recepcion` en una transacción.

**Ajustes:**
- Falta el control para **agregar líneas**: buscador de producto → elegir lote existente o "Nuevo lote" (número + vencimiento) → cantidad → costo. Botón quitar línea.
- Tras guardar, si el disparador subió algún precio (nuevo registro AUTOMÁTICO en `historial_precio`), mostrar un aviso: "El precio de X subió a S/ … por el nuevo costo".

## 6. `04_ventas.png` — Dispensación y ventas

- Tarjeta "Datos del Comprobante": selector FACTURA / BOLETA, N° Comprobante, RUC / DNI Cliente, Vendedor (empleado logueado), Estado (badge EMITIDA).
- Tarjeta "Detalle de Productos por Lote": buscador, tabla Código Lote, Producto, Vencimiento, Stock Disp., Cantidad (input), Precio Unit., Subtotal; aviso "Control automático: bloquea lotes vencidos y salidas mayores al stock disponible".
- Pie: Total Comprobante, **Anular Venta** (borde rojo), **Registrar Venta** (primario).

**Ajustes:**
- Insertar `detalle_venta` con `precio_unitario = NULL` para que la base aplique la promoción. Agregar columna **Promoción** (nombre o "—") y mostrar **precio de lista tachado** cuando haya descuento.
- Factura exige RUC (11 dígitos, 10/15/17/20); boleta admite DNI de 8 dígitos o vacío. Validar en el formulario pero mostrar el error de la base si igual falla.
- Al buscar, sugerir primero el lote que vence antes y no ofrecer lotes vencidos.
- **Anular Venta** solo DUEÑO, en ventas ya registradas de un mes abierto, con **modal que pide el motivo** (obligatorio).
- Total: calcularlo después de guardar leyendo `v_ganancia_venta`/`detalle_venta`, no en el navegador.

## 7. `05_movimientos.png` — Movimientos y valorización

- Barra: selector de lote, botones **+ Baja**, **+ Devolución a Proveedor**, **+ Ajuste** (solo DUEÑO).
- Tarjeta "Historial de Movimientos por Lote" (kárdex) con badge "Saldo actual": Fecha, Operación (badge), Documento, Entrada, Salida (ámbar), Saldo (negrita), Responsable. Fuente: `v_kardex WHERE codigo_lote = …`.
- Tarjeta "Valorización de Inventario y Revisión de Precios": Producto, Stock, Costo Prom., Precio Venta, Margen %, Revisión (badge). Fuente: `v_valorizacion_producto` (solo DUEÑO).

**Ajustes:**
- La base no numera bajas ni ajustes (no existen "BAJ-000003" ni "DEV-000002"): en Documento mostrar la factura de origen en devoluciones y "—" en lo demás; agregar columna **Motivo** (`v_kardex.motivo`).
- Formularios de + Baja / + Devolución (pide la recepción de origen) / + Ajuste (ENTRADA o SALIDA) con **motivo** obligatorio.
- En valorización agregar columna **Precio mínimo** (`precio_minimo`) y badge PRECIO BAJO EL COSTO (rojo).

## 8. `06_proveedores.png` — Proveedores (solo DUEÑO)

- Buscador (RUC o razón social) y botón **+ Nuevo Proveedor**.
- 3 KPI: Proveedores Activos, Empaques Recibidos, Total Comprado.
- Tabla "Directorio de proveedores": RUC, Razón Social, Recepciones, Empaques Recibidos, Importe Comprado, "Ver historial" (lista de recepciones de `v_detalle_recepcion`).
- Formulario "Nuevo proveedor": RUC (ayuda "11 dígitos · Debe iniciar con 10, 15, 17 o 20.") y Razón Social, botón **Guardar Proveedor**.
- Fuente: `proveedor` + `recepcion` + `detalle_recepcion` (consulta agregada, como el Cálculo 1 del informe).

## 9. `07_reportes.png` — Reportes de ganancias (solo DUEÑO)

- Selector Por Mes / Por Año, selector de año, botón **Exportar Excel / PDF**.
- 4 KPI: Ingresos Totales, Costo de Ventas, Ganancia Neta, Margen Real.
- Gráficos: "Evolución de Ingresos y Ganancias" (meses) y "Comparativo Anual" (años).
- Tabla "Detalle de Ganancias por Mes" con pestañas Mensual / Anual / Por producto: Periodo, Comprobantes, Ingresos, Costo de Ventas, Ganancia, Margen %.
- Fuentes: `v_ganancia_mensual`, `v_ganancia_anual`, y por producto agrupando `v_ganancia_venta`.

**Ajustes:**
- Agregar columnas **Descuentos** y **Estado** (badge CERRADO / ABIERTO) en la tabla mensual.
- Agregar botón **Cerrar mes** (llama a `sp_cerrar_mes`, con confirmación, solo para meses ya terminados y abiertos).
- El "Comparativo Anual" muestra solo los años que existan en `v_ganancia_anual`: quitar los datos "2024–2025 referenciales".
- Agregar pestaña **Por promoción** (`v_ganancia_promocion`).

---

## 10. Pantallas que faltan (diseñarlas con el mismo estilo)

| Pantalla | Rol | Contenido mínimo |
|---|---|---|
| Login | todos | Usuario, contraseña, botón Ingresar; mismo verde de la barra lateral; mensaje de error genérico |
| Promociones | DUEÑO | Tabla (nombre, tipo, valor, vigencia, alcance, estado) + formulario: nombre, PORCENTAJE/MONTO, valor, fecha inicio/fin, alcance por categorías y/o productos; botón Cancelar promoción |
| Historial de precios | DUEÑO | Tabla de `historial_precio`: producto, precio anterior → nuevo, costo vigente, origen (MANUAL / AUTOMÁTICO), fecha, usuario |
| Usuarios | DUEÑO | Tabla de `usuario` + empleado: usuario, nombre, rol, activo; crear/desactivar; reiniciar contraseña |
| Modal "Anular venta" | DUEÑO | Comprobante, motivo (obligatorio), confirmar |
| Modal "Cerrar mes" | DUEÑO | Año/mes, resumen previo (ingresos, ganancia), aviso "no se puede deshacer", confirmar |

## 11. Mapa de pantallas por rol

| Pantalla | Recepcionista | Dueño |
|---|---|---|
| Inicio | Alertas + lotes por vencer + promociones | Todo |
| Productos y Lotes | Consulta | Consulta + crear/editar |
| Recepción | Sí | Sí |
| Ventas | Registrar | Registrar + anular |
| Movimientos | Solo kárdex | Kárdex + baja/devolución/ajuste + valorización |
| Proveedores | — | Sí |
| Reportes | — | Sí + cerrar mes |
| Promociones / Historial de precios / Usuarios | — | Sí |
