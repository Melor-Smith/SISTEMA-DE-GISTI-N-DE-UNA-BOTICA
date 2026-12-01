-- =====================================================================
-- BOTICA BRISAS - Batería de pruebas (versión 5.2)
-- Ejecutar después de los scripts 01 a 04, 06 y 07, una prueba a la vez.
-- Cada prueba va dentro de BEGIN ... ROLLBACK: ninguna cambia los datos.
-- Las marcadas "DEBE FALLAR" tienen que mostrar el mensaje de error.
-- =====================================================================

-- P01 (RN-08). Vender más de lo que hay en el lote (PAR500-L2401 tiene 0)  -> DEBE FALLAR
BEGIN;
INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante) VALUES (2, now(), 'BOLETA', 'B001-000900');
INSERT INTO detalle_venta (id_venta, id_lote, cantidad) VALUES ((SELECT id_venta FROM venta WHERE numero_comprobante = 'B001-000900'), 1, 5);
ROLLBACK;

-- P02 (RN-19). Vender un lote vencido (CT2209 venció el 31/10/2026)  -> DEBE FALLAR
BEGIN;
INSERT INTO movimiento_inventario (id_lote,id_empleado,tipo_movimiento,fecha_movimiento,cantidad,motivo) VALUES (9,4,'ENTRADA',now(),1,'prueba');
INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante) VALUES (2, now(), 'BOLETA', 'B001-000900');
INSERT INTO detalle_venta (id_venta, id_lote, cantidad) VALUES ((SELECT id_venta FROM venta WHERE numero_comprobante = 'B001-000900'), 9, 1);
ROLLBACK;

-- P03 (RN-15). Registrar dos veces la factura F001-004512 del mismo proveedor  -> DEBE FALLAR
BEGIN;
INSERT INTO recepcion (id_proveedor, id_empleado, fecha_recepcion, numero_documento) VALUES (1, 3, '2026-11-18', 'F001-004512');
ROLLBACK;

-- P04 (Restricción). RUC del proveedor con 10 dígitos  -> DEBE FALLAR
BEGIN;
INSERT INTO proveedor (ruc, razon_social) VALUES ('2060123456', 'Prueba S.A.C.');
ROLLBACK;

-- P05 (RN-18). Repetir el número de comprobante B001-000101  -> DEBE FALLAR
BEGIN;
INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante) VALUES (2, '2026-11-20 10:00', 'BOLETA', 'B001-000101');
ROLLBACK;

-- P06 (RN-18). Emitir una factura sin el RUC del cliente  -> DEBE FALLAR
BEGIN;
INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante) VALUES (2, '2026-11-20 10:00', 'FACTURA', 'F001-000900');
ROLLBACK;

-- P07 (RN-16). Devolver 25 empaques de L2455 a la recepción 6, que trajo 20  -> DEBE FALLAR
BEGIN;
INSERT INTO movimiento_inventario (id_lote,id_empleado,id_recepcion,tipo_movimiento,fecha_movimiento,cantidad,motivo) VALUES (2,4,6,'DEVOLUCION',now(),25,'prueba');
ROLLBACK;

-- P08 (RN-21). Borrar una venta  -> DEBE FALLAR
BEGIN;
DELETE FROM venta WHERE numero_comprobante = 'B001-000101';
ROLLBACK;

-- P09 (RN-10). Borrar un movimiento del historial  -> DEBE FALLAR
BEGIN;
DELETE FROM movimiento_inventario WHERE id_movimiento = 1;
ROLLBACK;

-- P10 (RN-28). Editar a mano el costo promedio  -> DEBE FALLAR
BEGIN;
UPDATE producto SET costo_promedio = 1 WHERE codigo_producto = 'NAP550';
ROLLBACK;

-- P11 (RN-28). Editar a mano el stock de un lote  -> DEBE FALLAR
BEGIN;
UPDATE lote SET stock_actual = 999 WHERE id_lote = 2;
ROLLBACK;

-- P12 (RN-25). Cerrar noviembre antes de que termine  -> DEBE FALLAR
BEGIN;
CALL sp_cerrar_mes(2026, 11, 4);
ROLLBACK;

-- P13 (RN-25). Cerrar octubre por segunda vez  -> DEBE FALLAR
BEGIN;
CALL sp_cerrar_mes(2026, 10, 4);
ROLLBACK;

-- P14 (RN-25). Registrar una venta con fecha de octubre (mes cerrado)  -> DEBE FALLAR
BEGIN;
INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante) VALUES (2, '2026-10-15 10:00', 'BOLETA', 'B001-000400');
ROLLBACK;

-- P15 (RN-21). Anular una venta de septiembre (mes cerrado)  -> DEBE FALLAR
BEGIN;
UPDATE venta SET estado = 'ANULADA', id_empleado_anula = 4, motivo_anulacion = 'Prueba' WHERE numero_comprobante = 'F001-000033';
ROLLBACK;

-- P16 (RN-21). Anular una venta sin indicar el motivo  -> DEBE FALLAR
BEGIN;
UPDATE venta SET estado = 'ANULADA', id_empleado_anula = 4 WHERE numero_comprobante = 'B001-000215';
ROLLBACK;

-- P17 (RN-23). Alcance de promoción con categoría y producto en la misma fila  -> DEBE FALLAR
BEGIN;
INSERT INTO promocion_alcance (id_promocion, id_categoria, id_producto) VALUES (1, 1, 1);
ROLLBACK;

-- P18 (RN-23). Promoción con descuento de 100 %  -> DEBE FALLAR
BEGIN;
INSERT INTO promocion (nombre, tipo_descuento, valor, fecha_inicio, fecha_fin, id_empleado) VALUES ('Error', 'PORCENTAJE', 100, '2027-01-01', '2027-01-31', 4);
ROLLBACK;

-- P19 (RN-27). El rol técnico consulta la ganancia mensual  -> DEBE FALLAR
BEGIN;
SET LOCAL ROLE rol_recepcionista;
SELECT set_config('botica.id_empleado', '2', true);
SELECT * FROM v_ganancia_mensual;
ROLLBACK;

-- P20 (RN-27). El rol técnico cambia un precio de venta  -> DEBE FALLAR
BEGIN;
SET LOCAL ROLE rol_recepcionista;
SELECT set_config('botica.id_empleado', '2', true);
UPDATE producto SET precio_venta = 1 WHERE codigo_producto = 'PAR500';
ROLLBACK;

-- P21 (RN-27). El rol técnico consulta el costo promedio  -> DEBE FALLAR
BEGIN;
SET LOCAL ROLE rol_recepcionista;
SELECT set_config('botica.id_empleado', '2', true);
SELECT codigo_producto, costo_promedio FROM producto;
ROLLBACK;

-- P22 (RN-27). El rol técnico anula una venta  -> DEBE FALLAR
BEGIN;
SET LOCAL ROLE rol_recepcionista;
SELECT set_config('botica.id_empleado', '2', true);
UPDATE venta SET estado = 'ANULADA', id_empleado_anula = 2, motivo_anulacion = 'x' WHERE numero_comprobante = 'B001-000215';
ROLLBACK;

-- P23 (RN-27). El rol técnico registra una devolución al proveedor  -> DEBE FALLAR
BEGIN;
SET LOCAL ROLE rol_recepcionista;
SELECT set_config('botica.id_empleado', '2', true);
INSERT INTO movimiento_inventario (id_lote,id_empleado,id_recepcion,tipo_movimiento,fecha_movimiento,cantidad,motivo) VALUES (2,2,6,'DEVOLUCION',now(),1,'x');
ROLLBACK;

-- P24 (RN-20). Venta válida del rol técnico: 5 empaques de PAR500-L2455 sin indicar precio
BEGIN;
SET LOCAL ROLE rol_recepcionista;
SELECT set_config('botica.id_empleado', '2', true);
INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante) VALUES (2, now(), 'BOLETA', 'B001-000900');
INSERT INTO detalle_venta (id_venta, id_lote, cantidad) VALUES ((SELECT id_venta FROM venta WHERE numero_comprobante = 'B001-000900'), 2, 5);
RESET ROLE;
SELECT d.precio_lista, d.precio_unitario, round(d.costo_unitario,2) costo, (SELECT stock_actual FROM lote WHERE id_lote=2) stock_lote FROM detalle_venta d WHERE id_venta = (SELECT id_venta FROM venta WHERE numero_comprobante = 'B001-000900');
ROLLBACK;

-- P25 (RN-14/RN-17). Llega Naproxeno a S/ 32,00: sube el costo promedio y el precio
BEGIN;
INSERT INTO recepcion (id_proveedor, id_empleado, fecha_recepcion, numero_documento) VALUES (1, 3, '2026-11-20', 'F001-005100');
INSERT INTO detalle_recepcion (id_recepcion, id_lote, cantidad_recibida, costo_unitario) VALUES ((SELECT id_recepcion FROM recepcion WHERE numero_documento = 'F001-005100'), 7, 10, 32.00);
SELECT p.costo_promedio, p.precio_venta, h.precio_anterior, h.precio_nuevo, h.origen FROM producto p JOIN historial_precio h USING (id_producto) WHERE codigo_producto='NAP550';
ROLLBACK;

-- P26 (RN-21). Anular la boleta B001-000215 de noviembre (mes abierto)
BEGIN;
UPDATE venta SET estado = 'ANULADA', id_empleado_anula = 4, motivo_anulacion = 'Cliente devolvió el producto sin abrir' WHERE numero_comprobante = 'B001-000215';
SELECT (SELECT stock_actual FROM lote WHERE id_lote=13) vtc_stock, (SELECT stock_actual FROM lote WHERE id_lote=7) nap_stock, ingresos, ganancia FROM v_ganancia_mensual WHERE mes = 11;
ROLLBACK;

-- P27 (RN-23). Promoción de prueba (25 % en vitaminas) vigente hoy: se aplica; cancelada: ya no
BEGIN;
INSERT INTO promocion (nombre, tipo_descuento, valor, fecha_inicio, fecha_fin, id_empleado) VALUES ('Prueba vitaminas', 'PORCENTAJE', 25, CURRENT_DATE, CURRENT_DATE + 10, 4);
INSERT INTO promocion_alcance (id_promocion, id_categoria) SELECT pr.id_promocion, c.id_categoria FROM promocion pr, categoria c WHERE pr.nombre = 'Prueba vitaminas' AND c.nombre_categoria = 'Vitaminas y suplementos';
INSERT INTO venta (id_empleado, tipo_comprobante, numero_comprobante) VALUES (2, 'BOLETA', 'B001-000500');
INSERT INTO detalle_venta (id_venta, id_lote, cantidad) VALUES ((SELECT id_venta FROM venta WHERE numero_comprobante = 'B001-000500'), 13, 2);
UPDATE promocion SET estado = 'CANCELADA' WHERE nombre = 'Prueba vitaminas';
INSERT INTO venta (id_empleado, tipo_comprobante, numero_comprobante) VALUES (2, 'BOLETA', 'B001-000501');
INSERT INTO detalle_venta (id_venta, id_lote, cantidad) VALUES ((SELECT id_venta FROM venta WHERE numero_comprobante = 'B001-000501'), 13, 1);
SELECT numero_comprobante, precio_lista, precio_unitario, promocion FROM v_ganancia_venta WHERE numero_comprobante IN ('B001-000500','B001-000501') ORDER BY 1;
ROLLBACK;

-- P28 (RN-14). La venta F001-000033 conserva el costo del día en que se vendió
BEGIN;
SELECT numero_comprobante, costo_unitario, ganancia FROM v_ganancia_venta WHERE numero_comprobante = 'F001-000033';
ROLLBACK;

-- P29 (M1). Precio manual de S/ 0,01 escrito por el vendedor  -> DEBE FALLAR
BEGIN;
SET LOCAL ROLE rol_recepcionista;
SELECT set_config('botica.id_empleado', '2', true);
INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante) VALUES (2, now(), 'BOLETA', 'B001-000900');
INSERT INTO detalle_venta (id_venta, id_lote, cantidad, precio_unitario) VALUES ((SELECT id_venta FROM venta WHERE numero_comprobante = 'B001-000900'), 2, 10, 0.01);
ROLLBACK;

-- P30 (M1). Precio manual mayor al de lista (S/ 15,00 por un Paracetamol de S/ 12,00)  -> DEBE FALLAR
BEGIN;
INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante) VALUES (2, now(), 'BOLETA', 'B001-000900');
INSERT INTO detalle_venta (id_venta, id_lote, cantidad, precio_unitario) VALUES ((SELECT id_venta FROM venta WHERE numero_comprobante = 'B001-000900'), 2, 1, 15.00);
ROLLBACK;

-- P31 (M2). Agregar una línea a la venta 1, de agosto (mes cerrado)  -> DEBE FALLAR
BEGIN;
SET LOCAL ROLE rol_recepcionista;
SELECT set_config('botica.id_empleado', '2', true);
INSERT INTO detalle_venta (id_venta, id_lote, cantidad) VALUES (1, 2, 3);
ROLLBACK;

-- P32 (M3). Registrar una venta con fecha futura (2030-01-01)  -> DEBE FALLAR
BEGIN;
INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante) VALUES (2, '2030-01-01', 'BOLETA', 'B001-000702');
ROLLBACK;

-- P33 (M5). Registrar un ajuste de salida sin motivo  -> DEBE FALLAR
BEGIN;
SET LOCAL ROLE rol_dueno;
INSERT INTO movimiento_inventario (id_lote,id_empleado,tipo_movimiento,cantidad) VALUES (2,4,'SALIDA',1);
ROLLBACK;

-- P34 (M1). Precio manual válido: S/ 11,00 por un Paracetamol de S/ 12,00
BEGIN;
INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante) VALUES (2, now(), 'BOLETA', 'B001-000900');
INSERT INTO detalle_venta (id_venta, id_lote, cantidad, precio_unitario) VALUES ((SELECT id_venta FROM venta WHERE numero_comprobante = 'B001-000900'), 2, 1, 11.00);
SELECT precio_lista, precio_unitario, id_promocion FROM detalle_venta WHERE id_venta = (SELECT id_venta FROM venta WHERE numero_comprobante = 'B001-000900');
ROLLBACK;

-- P35 (M4). La dueña cambia un precio: el historial guarda su id_empleado
BEGIN;
SET LOCAL ROLE rol_dueno;
SELECT set_config('botica.id_empleado', '4', true);
UPDATE producto SET precio_venta = 13.00 WHERE codigo_producto = 'PAR500';
SELECT precio_anterior, precio_nuevo, origen, id_empleado FROM historial_precio ORDER BY id_historial DESC LIMIT 1;
ROLLBACK;

-- P36 (M6). Se anula la única venta con promoción: la promoción sigue en el reporte
BEGIN;
UPDATE venta SET estado='ANULADA', id_empleado_anula=4, motivo_anulacion='prueba' WHERE numero_comprobante='F001-000036';
SELECT promocion, lineas_vendidas, ingresos FROM v_ganancia_promocion;
ROLLBACK;

-- P37 (M7). La dueña corrige un vencimiento: el cambio queda registrado
BEGIN;
SET LOCAL ROLE rol_dueno;
SELECT set_config('botica.id_empleado', '4', true);
UPDATE lote SET fecha_vencimiento = '2027-12-31' WHERE id_lote = 9;
RESET ROLE;
SELECT id_lote, fecha_anterior, fecha_nueva, id_empleado FROM historial_vencimiento;
ROLLBACK;

-- P38 (P1). El técnico registra un lote nuevo al recibir mercadería
BEGIN;
SET LOCAL ROLE rol_recepcionista;
SELECT set_config('botica.id_empleado', '2', true);
INSERT INTO lote (id_producto, numero_lote, fecha_vencimiento) VALUES (1, 'L9999', '2028-06-30') RETURNING id_lote, numero_lote, stock_actual;
ROLLBACK;

-- P39 (P2). El técnico lee el precio aplicado con RETURNING
BEGIN;
SET LOCAL ROLE rol_recepcionista;
SELECT set_config('botica.id_empleado', '2', true);
INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante) VALUES (2, now(), 'BOLETA', 'B001-000900');
INSERT INTO detalle_venta (id_venta, id_lote, cantidad) VALUES ((SELECT id_venta FROM venta WHERE numero_comprobante = 'B001-000900'), 2, 1) RETURNING precio_lista, precio_unitario, id_promocion;
ROLLBACK;

-- P40 (07). El técnico registra una baja y un proveedor
BEGIN;
SET LOCAL ROLE rol_recepcionista;
SELECT set_config('botica.id_empleado', '2', true);
INSERT INTO movimiento_inventario (id_lote,id_empleado,tipo_movimiento,cantidad,motivo) VALUES (2,2,'BAJA',1,'Caja rota') RETURNING tipo_movimiento;
INSERT INTO proveedor (ruc, razon_social) VALUES ('20111222333','Prueba S.A.C.') RETURNING razon_social;
ROLLBACK;

-- P41 (07). El técnico solo ve sus ventas del día (seguridad por filas)
BEGIN;
SET LOCAL ROLE rol_recepcionista;
SELECT set_config('botica.id_empleado', '2', true);
SELECT count(*) AS ventas_visibles_antes FROM venta;
INSERT INTO venta (id_empleado, tipo_comprobante, numero_comprobante) VALUES (2, 'BOLETA', fn_siguiente_comprobante('B001')) RETURNING numero_comprobante;
SELECT count(*) AS ventas_visibles_despues FROM venta;
ROLLBACK;

-- P42 (07). El técnico registra una venta a nombre de otro empleado  -> DEBE FALLAR
BEGIN;
SET LOCAL ROLE rol_recepcionista;
SELECT set_config('botica.id_empleado', '2', true);
INSERT INTO venta (id_empleado, tipo_comprobante, numero_comprobante) VALUES (3, 'BOLETA', 'B001-000990');
ROLLBACK;
