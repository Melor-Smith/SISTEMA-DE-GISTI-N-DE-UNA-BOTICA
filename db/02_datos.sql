-- =====================================================================
-- BOTICA BRISAS - Script 02: datos de prueba (versión 5)
--
-- IMPORTANTE: con costo promedio móvil el ORDEN importa. Las recepciones,
-- ventas y movimientos se cargan en orden de fecha, como pasaría en la
-- botica. Si se cargan todas las compras primero, las ventas de agosto
-- tomarían el costo de compras de noviembre.
-- =====================================================================

INSERT INTO categoria (nombre_categoria) VALUES
  ('Analgésicos y antipiréticos'),
  ('Antibióticos'),
  ('Antiinflamatorios'),
  ('Antihistamínicos'),
  ('Gastrointestinales'),
  ('Vitaminas y suplementos'),
  ('Productos para bebés');

INSERT INTO ubicacion (zona, estante) VALUES
  ('Mostrador', 'M1'), ('Mostrador', 'M2'),
  ('Almacén', 'A1'), ('Almacén', 'A2'), ('Almacén', 'B1'),
  ('Vitrina', 'V1');

INSERT INTO laboratorio (nombre_laboratorio) VALUES
  ('Genfar'), ('Portugal'), ('Medifarma'), ('Farmindustria');

INSERT INTO proveedor (ruc, razon_social) VALUES
  ('20601234561', 'Distribuidora Farmacéutica Huallaga S.A.C.'),
  ('20487654329', 'Droguería Selva Central E.I.R.L.'),
  ('20559871234', 'Corporación Medisalud Tingo María S.A.C.');

-- La dueña también es empleada del sistema: cierra meses, crea promociones y anula ventas.
INSERT INTO empleado (dni, nombre_empleado, cargo) VALUES
  ('45127836', 'Rosa Elena Quispe Ramírez', 'Químico farmacéutico'),   -- 1
  ('70451298', 'Luis Alberto Torres Vela',  'Técnico de farmacia'),    -- 2
  ('73829146', 'María Fernanda Ríos Pinedo','Auxiliar de almacén'),    -- 3
  ('41236587', 'Dueña de la botica',        'Dueña');                  -- 4

-- Cuentas de la aplicación web. El hash lo genera la aplicación;
-- estos son solo de ejemplo.
INSERT INTO usuario (id_empleado, usuario, clave_hash, rol) VALUES
  (4, 'duena',  '$2b$12$ejemplo.hash.generado.por.la.aplicacion.web.aaaaaaa', 'DUENO'),
  (2, 'ltorres','$2b$12$ejemplo.hash.generado.por.la.aplicacion.web.bbbbbbb', 'RECEPCIONISTA'),
  (3, 'mrios',  '$2b$12$ejemplo.hash.generado.por.la.aplicacion.web.ccccccc', 'RECEPCIONISTA');

INSERT INTO producto (id_categoria, id_ubicacion, id_laboratorio, codigo_producto,
                      nombre_producto, concentracion, forma_farmaceutica,
                      tipo_empaque, unidades_por_empaque, registro_sanitario,
                      precio_venta, stock_minimo) VALUES
  (1, 1, 1, 'PAR500', 'Paracetamol', '500 mg', 'Tableta', 'Caja', 100, 'EN-01245', 11.50, 10),
  (3, 1, 2, 'IBU400', 'Ibuprofeno',  '400 mg', 'Tableta', 'Caja', 100, 'EN-02310', 16.00, 10),
  (2, 3, 3, 'AMO500', 'Amoxicilina', '500 mg', 'Cápsula', 'Caja', 100, 'EN-03477', 30.00, 8),
  (2, 3, 4, 'AZI500', 'Azitromicina','500 mg', 'Tableta', 'Caja', 3,   'EN-04102', 10.00, 15),
  (3, 4, 1, 'NAP550', 'Naproxeno',   '550 mg', 'Tableta', 'Caja', 100, 'EN-05588', 38.00, 5),
  (4, 2, 2, 'LOR010', 'Loratadina',  '10 mg',  'Tableta', 'Caja', 100, 'EN-06231', 14.00, 8),
  (4, 2, 3, 'CET010', 'Cetirizina',  '10 mg',  'Tableta', 'Caja', 100, 'EN-07019', 15.00, 8),
  (5, 4, 4, 'OME020', 'Omeprazol',   '20 mg',  'Cápsula', 'Caja', 100, 'EN-08764', 20.00, 10),
  (5, 5, 3, 'SRO001', 'Sales de rehidratación oral', NULL, 'Polvo para solución oral',
                                                'Caja', 50,  'EN-09350', 35.00, 5),
  (6, 6, 2, 'VTC500', 'Vitamina C',  '500 mg', 'Tableta masticable', 'Frasco', 100,
                                                             'EN-10427', 26.00, 6);

INSERT INTO lote (id_producto, numero_lote, fecha_vencimiento) VALUES
  (1, 'L2401', '2027-08-31'),  -- 1  Paracetamol
  (1, 'L2455', '2028-02-29'),  -- 2  Paracetamol (otro lote)
  (2, 'IB0932','2027-05-31'),  -- 3  Ibuprofeno
  (3, 'AM7781','2026-12-31'),  -- 4  Amoxicilina (próximo a vencer)
  (3, 'AM8102','2027-10-31'),  -- 5  Amoxicilina (otro lote)
  (4, 'AZ3310','2027-03-31'),  -- 6  Azitromicina
  (5, 'NP1204','2027-01-15'),  -- 7  Naproxeno (próximo a vencer)
  (6, 'LR5567','2028-01-31'),  -- 8  Loratadina
  (7, 'CT2209','2026-10-31'),  -- 9  Cetirizina (vencido)
  (8, 'OM4410','2027-06-30'),  -- 10 Omeprazol
  (8, 'OM4522','2027-12-31'),  -- 11 Omeprazol (otro lote)
  (9, 'SR0098','2027-04-30'),  -- 12 Sales de rehidratación
  (10,'VC6001','2027-09-30'),  -- 13 Vitamina C
  (2, 'IB1015','2028-03-31');  -- 14 Ibuprofeno (otro lote)

-- Promoción de prueba: 10 % en analgésicos por el aniversario de la botica.
INSERT INTO promocion (nombre, tipo_descuento, valor, fecha_inicio, fecha_fin, id_empleado)
VALUES ('Aniversario Botica Brisas', 'PORCENTAJE', 10, '2026-11-01', '2026-11-15', 4);
INSERT INTO promocion_alcance (id_promocion, id_categoria) VALUES (1, 1);

-- ===================== AGOSTO 2026 =====================
INSERT INTO recepcion (id_proveedor, id_empleado, fecha_recepcion, numero_documento)
VALUES (1, 3, '2026-08-10', 'F001-004512');                                   -- recepción 1
INSERT INTO detalle_recepcion (id_recepcion, id_lote, cantidad_recibida, costo_unitario)
VALUES (1, 1, 40, 8.50), (1, 3, 30, 11.00), (1, 4, 20, 22.00);

INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante, documento_cliente)
VALUES (2, '2026-08-15 10:20', 'BOLETA', 'B001-000101', NULL);                -- venta 1
INSERT INTO detalle_venta (id_venta, id_lote, cantidad, precio_unitario) VALUES (1, 1, 12, NULL);

INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante, documento_cliente)
VALUES (2, '2026-08-20 16:05', 'BOLETA', 'B001-000102', '45781236');          -- venta 2
INSERT INTO detalle_venta (id_venta, id_lote, cantidad, precio_unitario) VALUES (2, 3, 10, NULL);

INSERT INTO recepcion (id_proveedor, id_empleado, fecha_recepcion, numero_documento)
VALUES (2, 3, '2026-08-25', 'F002-000871');                                   -- recepción 2
INSERT INTO detalle_recepcion (id_recepcion, id_lote, cantidad_recibida, costo_unitario)
VALUES (2, 6, 50, 6.50), (2, 8, 25, 9.00), (2, 9, 15, 10.00);

-- ===================== SEPTIEMBRE 2026 =====================
INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante, documento_cliente)
VALUES (1, '2026-09-02 11:30', 'FACTURA', 'F001-000031', '20512345678');      -- venta 3
INSERT INTO detalle_venta (id_venta, id_lote, cantidad, precio_unitario) VALUES (3, 4, 8, NULL);

INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante, documento_cliente)
VALUES (2, '2026-09-10 09:45', 'FACTURA', 'F001-000032', '20498765432');      -- venta 4
INSERT INTO detalle_venta (id_venta, id_lote, cantidad, precio_unitario) VALUES (4, 1, 20, NULL);

INSERT INTO recepcion (id_proveedor, id_empleado, fecha_recepcion, numero_documento)
VALUES (1, 2, '2026-09-15', 'F001-004730');                                   -- recepción 3
INSERT INTO detalle_recepcion (id_recepcion, id_lote, cantidad_recibida, costo_unitario)
VALUES (3, 7, 12, 28.00), (3, 10, 30, 14.00), (3, 12, 10, 25.00);

INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante, documento_cliente)
VALUES (2, '2026-09-18 18:10', 'FACTURA', 'F001-000033', '20512345678');      -- venta 5
INSERT INTO detalle_venta (id_venta, id_lote, cantidad, precio_unitario)
VALUES (5, 6, 35, 9.50);                     -- descuento por volumen, escrito a mano

INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante, documento_cliente)
VALUES (1, '2026-09-25 12:00', 'BOLETA', 'B001-000148', '71236548');          -- venta 6
INSERT INTO detalle_venta (id_venta, id_lote, cantidad, precio_unitario) VALUES (6, 8, 20, NULL);

-- La dueña sube el Paracetamol de S/ 11,50 a S/ 12,00 (queda en HISTORIAL_PRECIO).
UPDATE producto SET precio_venta = 12.00 WHERE codigo_producto = 'PAR500';

-- ===================== OCTUBRE 2026 =====================
INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante, documento_cliente)
VALUES (2, '2026-10-03 15:40', 'FACTURA', 'F001-000034', '20498765432');      -- venta 7
INSERT INTO detalle_venta (id_venta, id_lote, cantidad, precio_unitario) VALUES (7, 3, 18, NULL);

INSERT INTO recepcion (id_proveedor, id_empleado, fecha_recepcion, numero_documento)
VALUES (3, 3, '2026-10-05', 'F010-002215');                                   -- recepción 4
INSERT INTO detalle_recepcion (id_recepcion, id_lote, cantidad_recibida, costo_unitario)
VALUES (4, 13, 20, 18.00), (4, 5, 25, 21.50), (4, 2, 50, 8.20);

INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante, documento_cliente)
VALUES (2, '2026-10-12 10:15', 'FACTURA', 'F001-000035', '20512345678');      -- venta 8
INSERT INTO detalle_venta (id_venta, id_lote, cantidad, precio_unitario)
VALUES (8, 10, 28, 19.50);                   -- descuento escrito a mano

INSERT INTO movimiento_inventario (id_lote, id_empleado, id_recepcion, tipo_movimiento,
                                   fecha_movimiento, cantidad, motivo)
VALUES (12, 1, 3, 'DEVOLUCION', '2026-10-14 09:00', 2, 'Cajas con sobres rotos');

INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante, documento_cliente)
VALUES (2, '2026-10-20 17:25', 'BOLETA', 'B001-000187', NULL);                -- venta 9
INSERT INTO detalle_venta (id_venta, id_lote, cantidad, precio_unitario) VALUES (9, 1, 8, NULL);

INSERT INTO recepcion (id_proveedor, id_empleado, fecha_recepcion, numero_documento)
VALUES (2, 2, '2026-10-28', 'F002-000935');                                   -- recepción 5
INSERT INTO detalle_recepcion (id_recepcion, id_lote, cantidad_recibida, costo_unitario)
VALUES (5, 11, 30, 13.50), (5, 14, 40, 10.80);

-- ===================== NOVIEMBRE 2026 =====================
INSERT INTO movimiento_inventario (id_lote, id_empleado, id_recepcion, tipo_movimiento,
                                   fecha_movimiento, cantidad, motivo)
VALUES (9, 1, NULL, 'BAJA',    '2026-11-02 08:30', 15, 'Lote vencido el 31/10/2026'),
       (7, 1, NULL, 'ENTRADA', '2026-11-05 08:45', 1,  'Caja hallada en el conteo físico');

INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante, documento_cliente)
VALUES (2, '2026-11-08 11:00', 'BOLETA', 'B001-000215', NULL);                -- venta 10
INSERT INTO detalle_venta (id_venta, id_lote, cantidad, precio_unitario)
VALUES (10, 13, 9, NULL), (10, 7, 9, NULL);

INSERT INTO recepcion (id_proveedor, id_empleado, fecha_recepcion, numero_documento)
VALUES (1, 3, '2026-11-10', 'F001-004988');                                   -- recepción 6
INSERT INTO detalle_recepcion (id_recepcion, id_lote, cantidad_recibida, costo_unitario)
VALUES (6, 2, 20, 8.20), (6, 6, 30, 6.80);

INSERT INTO venta (id_empleado, fecha_venta, tipo_comprobante, numero_comprobante, documento_cliente)
VALUES (1, '2026-11-13 10:05', 'FACTURA', 'F001-000036', '20498765432');      -- venta 11
INSERT INTO detalle_venta (id_venta, id_lote, cantidad, precio_unitario)
VALUES (11, 2, 15, NULL),   -- Paracetamol: entra la promoción de aniversario (10 %)
       (11, 4, 6,  NULL);   -- Amoxicilina: sin promoción

-- ===================== CIERRES =====================
-- La dueña cierra agosto, septiembre y octubre. Noviembre sigue abierto.
CALL sp_cerrar_mes(2026, 8,  4);
CALL sp_cerrar_mes(2026, 9,  4);
CALL sp_cerrar_mes(2026, 10, 4);
