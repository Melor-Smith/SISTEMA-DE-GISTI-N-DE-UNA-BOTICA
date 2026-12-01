-- =====================================================================
-- BOTICA BRISAS - Script 05: pruebas (versión 5)
-- Ejecutar después de los scripts 01 a 04, 06 y 07, UNA prueba a la vez en pgAdmin.
-- Las marcadas "DEBE FALLAR" tienen que mostrar el mensaje de error.
-- Las que cambian datos van dentro de BEGIN ... ROLLBACK; las que deben fallar
-- no cambian nada porque PostgreSQL las rechaza. La batería completa, con todas
-- las pruebas dentro de una transacción, está en pruebas_informe.sql.
-- =====================================================================

-- ---------- A. Costo promedio ponderado móvil ----------

-- A1. Costo promedio actual de cada producto (lo calculó cada recepción).
SELECT codigo_producto, costo_promedio, precio_venta FROM producto ORDER BY codigo_producto;

-- A2. La venta de septiembre de Azitromicina quedó con el costo de ese día
--     (S/ 6,50), aunque en noviembre llegó otra compra a S/ 6,80.
SELECT numero_comprobante, codigo_producto, costo_unitario, ganancia
FROM v_ganancia_venta WHERE numero_comprobante = 'F001-000033';

-- A3. Llega Naproxeno más caro (S/ 32,00): el costo sube a 30,86 y el precio
--     sube solo de S/ 38,00 a S/ 41,20 para mantener el 25 %. Queda en el historial.
BEGIN;
INSERT INTO recepcion (id_proveedor, id_empleado, fecha_recepcion, numero_documento)
VALUES (1, 3, '2026-11-20', 'F001-005100');
INSERT INTO detalle_recepcion (id_recepcion, id_lote, cantidad_recibida, costo_unitario)
VALUES ((SELECT id_recepcion FROM recepcion WHERE numero_documento = 'F001-005100'), 7, 10, 32.00);
SELECT codigo_producto, costo_promedio, precio_venta FROM producto WHERE codigo_producto = 'NAP550';
SELECT * FROM historial_precio ORDER BY id_historial;
ROLLBACK;

-- A4. DEBE FALLAR: editar el costo promedio a mano.
UPDATE producto SET costo_promedio = 1 WHERE codigo_producto = 'NAP550';

-- A5. DEBE FALLAR: editar el stock a mano.
UPDATE lote SET stock_actual = 999 WHERE id_lote = 2;

-- ---------- B. Ganancia mensual y anual ----------

-- B1. Reporte mensual: agosto a octubre CERRADOS, noviembre ABIERTO.
SELECT * FROM v_ganancia_mensual ORDER BY anio, mes;

-- B2. Reporte anual (suma de los meses).
SELECT * FROM v_ganancia_anual;

-- B3. DEBE FALLAR: cerrar el mes en curso antes de que termine.
--     Va dentro de BEGIN ... ROLLBACK: si se ejecuta cuando el mes ya terminó,
--     el cierre funcionaría y, sin la transacción, quedaría guardado.
BEGIN;
CALL sp_cerrar_mes(EXTRACT(YEAR FROM CURRENT_DATE)::int, EXTRACT(MONTH FROM CURRENT_DATE)::int, 4);
ROLLBACK;

-- B4. DEBE FALLAR: cerrar octubre dos veces.
CALL sp_cerrar_mes(2026, 10, 4);

-- B5. DEBE FALLAR: registrar una venta con fecha de un mes cerrado.
INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante)
VALUES (2, '2026-10-15 10:00', 'BOLETA', 'B001-000400');

-- B6. DEBE FALLAR: anular una venta de septiembre (mes cerrado).
UPDATE venta SET estado = 'ANULADA', id_empleado_anula = 4, motivo_anulacion = 'Prueba'
WHERE numero_comprobante = 'F001-000033';

-- B7. Anular una venta de noviembre (mes abierto): funciona, guarda quién y por qué,
--     devuelve el stock y el reporte de noviembre baja.
BEGIN;
UPDATE venta SET estado = 'ANULADA', id_empleado_anula = 4,
                 motivo_anulacion = 'Cliente devolvió el producto sin abrir'
WHERE numero_comprobante = 'B001-000215';
SELECT numero_comprobante, estado, id_empleado_anula, fecha_anulacion, motivo_anulacion
FROM venta WHERE numero_comprobante = 'B001-000215';
SELECT * FROM v_ganancia_mensual WHERE mes = 11;
ROLLBACK;

-- B8. DEBE FALLAR: anular sin decir el motivo.
UPDATE venta SET estado = 'ANULADA', id_empleado_anula = 4
WHERE numero_comprobante = 'B001-000215';

-- ---------- C. Promociones ----------

-- C1. La venta del 13/11 aplicó sola el 10 % de aniversario al Paracetamol.
SELECT numero_comprobante, codigo_producto, precio_lista, precio_unitario, promocion
FROM v_ganancia_venta WHERE numero_comprobante = 'F001-000036';

-- C2. 25 % en vitaminas y productos para bebés, vigente desde hoy por 10 días.
--     Una venta de hoy toma el descuento; después de cancelar la promoción, otra
--     venta de hoy ya no. (Desde el script 06 no se aceptan ventas con fecha futura,
--     por eso la prueba usa la fecha actual.)
BEGIN;
INSERT INTO promocion (nombre, tipo_descuento, valor, fecha_inicio, fecha_fin, id_empleado)
VALUES ('Promoción de prueba', 'PORCENTAJE', 25, CURRENT_DATE, CURRENT_DATE + 10, 4);
INSERT INTO promocion_alcance (id_promocion, id_categoria)
SELECT pr.id_promocion, c.id_categoria
FROM promocion pr, categoria c
WHERE pr.nombre = 'Promoción de prueba'
  AND c.nombre_categoria IN ('Vitaminas y suplementos', 'Productos para bebés');

INSERT INTO venta (id_empleado, tipo_comprobante, numero_comprobante)
VALUES (2, 'BOLETA', 'B001-000500');
INSERT INTO detalle_venta (id_venta, id_lote, cantidad)
VALUES ((SELECT id_venta FROM venta WHERE numero_comprobante = 'B001-000500'), 13, 2);

UPDATE promocion SET estado = 'CANCELADA' WHERE nombre = 'Promoción de prueba';
INSERT INTO venta (id_empleado, tipo_comprobante, numero_comprobante)
VALUES (2, 'BOLETA', 'B001-000501');
INSERT INTO detalle_venta (id_venta, id_lote, cantidad)
VALUES ((SELECT id_venta FROM venta WHERE numero_comprobante = 'B001-000501'), 13, 1);

SELECT numero_comprobante, fecha_venta::date, precio_lista, precio_unitario,
       promocion, ganancia, margen_pct
FROM v_ganancia_venta WHERE numero_comprobante IN ('B001-000500', 'B001-000501');
SELECT * FROM v_ganancia_promocion;
ROLLBACK;

-- C3. DEBE FALLAR: promoción que aplica a una categoría y a un producto en la misma fila.
INSERT INTO promocion_alcance (id_promocion, id_categoria, id_producto) VALUES (1, 1, 1);

-- C4. DEBE FALLAR: descuento de 100 % o más.
INSERT INTO promocion (nombre, tipo_descuento, valor, fecha_inicio, fecha_fin, id_empleado)
VALUES ('Error', 'PORCENTAJE', 100, '2027-01-01', '2027-01-31', 4);

-- ---------- D. Roles ----------

-- D1. DEBE FALLAR: la recepcionista no ve las ganancias.
SET ROLE rol_recepcionista;
SELECT * FROM v_ganancia_mensual;
RESET ROLE;

-- D2. DEBE FALLAR: la recepcionista no cambia precios.
SET ROLE rol_recepcionista;
UPDATE producto SET precio_venta = 1 WHERE codigo_producto = 'PAR500';
RESET ROLE;

-- D3. DEBE FALLAR: la recepcionista no ve el costo promedio.
SET ROLE rol_recepcionista;
SELECT codigo_producto, costo_promedio FROM producto;
RESET ROLE;

-- D4. La recepcionista (técnico) sí vende: los disparadores descuentan el stock por ella.
--     Desde 07_tecnico.sql indica su empleado (seguridad por filas).
BEGIN;
SET LOCAL ROLE rol_recepcionista;
SELECT set_config('botica.id_empleado', '2', true);
INSERT INTO venta (id_empleado, tipo_comprobante, numero_comprobante)
VALUES (2, 'BOLETA', 'B001-000600');
INSERT INTO detalle_venta (id_venta, id_lote, cantidad)
VALUES ((SELECT id_venta FROM venta WHERE numero_comprobante = 'B001-000600'), 2, 5);
SELECT codigo_producto, stock_total, stock_vendible FROM v_stock_producto
WHERE codigo_producto = 'PAR500';
ROLLBACK;

-- D5. DEBE FALLAR: la recepcionista no puede anular.
SET ROLE rol_recepcionista;
UPDATE venta SET estado = 'ANULADA', id_empleado_anula = 2, motivo_anulacion = 'x'
WHERE numero_comprobante = 'B001-000215';
RESET ROLE;

-- D6. La dueña sí ve las ganancias.
SET ROLE rol_dueno;
SELECT * FROM v_ganancia_anual;
RESET ROLE;
