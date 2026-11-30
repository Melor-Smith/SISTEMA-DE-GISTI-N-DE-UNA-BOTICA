-- =====================================================================
-- BOTICA BRISAS - Script 04: roles y permisos (versión 5)
--
-- Dos perfiles, como pide la aplicación web:
--   rol_dueno          : todo lo de la botica (precios, promociones, reportes
--                        de ganancia, cierres, anulaciones, bajas y ajustes).
--   rol_recepcionista  : recibe mercadería y vende. No ve costos promedio ni
--                        ganancias, no cambia precios, no anula ni da de baja.
--
-- La aplicación web se conecta con un solo usuario (app_web). Tras el login
-- lee USUARIO.rol y, en cada petición, cambia de rol:
--     SET ROLE rol_recepcionista;   -- o rol_dueno
-- Así PostgreSQL rechaza lo que ese perfil no puede hacer aunque la página
-- web tenga un error.
-- =====================================================================

DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'rol_dueno') THEN
    CREATE ROLE rol_dueno NOLOGIN;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'rol_recepcionista') THEN
    CREATE ROLE rol_recepcionista NOLOGIN;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'app_web') THEN
    CREATE ROLE app_web LOGIN NOINHERIT PASSWORD 'cambiar_esta_clave';
  END IF;
END $$;

GRANT rol_dueno, rol_recepcionista TO app_web;
GRANT USAGE ON SCHEMA public TO rol_dueno, rol_recepcionista, app_web;

-- El login necesita leer USUARIO antes de saber el rol.
GRANT SELECT ON usuario TO app_web;

-- El cierre de mes solo lo ejecuta la dueña.
REVOKE EXECUTE ON PROCEDURE sp_cerrar_mes(INT, INT, INT) FROM PUBLIC;
GRANT  EXECUTE ON PROCEDURE sp_cerrar_mes(INT, INT, INT) TO rol_dueno;

-- ---------------------------------------------------------------------
-- RECEPCIONISTA
-- ---------------------------------------------------------------------
GRANT SELECT ON categoria, ubicacion, laboratorio, proveedor, empleado,
                lote, recepcion, venta, promocion, promocion_alcance
      TO rol_recepcionista;

-- Del producto ve todo menos el costo promedio y el margen objetivo.
GRANT SELECT (id_producto, id_categoria, id_ubicacion, id_laboratorio, codigo_producto,
              nombre_producto, concentracion, forma_farmaceutica, tipo_empaque,
              unidades_por_empaque, registro_sanitario, precio_venta, stock_minimo)
      ON producto TO rol_recepcionista;

-- Registra recepciones (con el costo de la factura) y ventas.
GRANT INSERT ON recepcion, detalle_recepcion, venta, detalle_venta TO rol_recepcionista;
GRANT USAGE ON SEQUENCE recepcion_id_recepcion_seq,
                        detalle_recepcion_id_detalle_recepcion_seq,
                        venta_id_venta_seq,
                        detalle_venta_id_detalle_venta_seq
      TO rol_recepcionista;

-- Vistas operativas.
GRANT SELECT ON v_stock_producto, v_lotes_por_vencer, v_detalle_recepcion,
                v_kardex, v_promociones_vigentes
      TO rol_recepcionista;

-- ---------------------------------------------------------------------
-- DUEÑO
-- ---------------------------------------------------------------------
GRANT SELECT ON ALL TABLES IN SCHEMA public TO rol_dueno;   -- tablas y vistas
GRANT USAGE  ON ALL SEQUENCES IN SCHEMA public TO rol_dueno;

-- Catálogo y cuentas de usuario.
GRANT INSERT ON categoria, ubicacion, laboratorio, proveedor, empleado,
                producto, lote, usuario
      TO rol_dueno;
GRANT UPDATE ON categoria, ubicacion, laboratorio, proveedor, empleado, usuario
      TO rol_dueno;
-- Del producto puede cambiar todo menos costo_promedio (lo calcula la base).
GRANT UPDATE (id_categoria, id_ubicacion, id_laboratorio, nombre_producto, concentracion,
              forma_farmaceutica, tipo_empaque, unidades_por_empaque,
              precio_venta, stock_minimo, margen_objetivo)
      ON producto TO rol_dueno;
GRANT UPDATE (fecha_vencimiento) ON lote TO rol_dueno;   -- corregir un vencimiento mal escrito

-- Operaciones.
GRANT INSERT ON recepcion, detalle_recepcion, venta, detalle_venta,
                movimiento_inventario
      TO rol_dueno;
-- Anular ventas: solo estas columnas.
GRANT UPDATE (estado, id_empleado_anula, fecha_anulacion, motivo_anulacion)
      ON venta TO rol_dueno;

-- Promociones: crear, cambiar alcance y cancelar.
GRANT INSERT ON promocion, promocion_alcance TO rol_dueno;
GRANT DELETE ON promocion_alcance TO rol_dueno;
GRANT UPDATE (nombre, fecha_fin, estado) ON promocion TO rol_dueno;

-- Nadie (ni la dueña) tiene UPDATE sobre lote.stock_actual,
-- producto.costo_promedio, historial_precio ni cierre_mensual.
