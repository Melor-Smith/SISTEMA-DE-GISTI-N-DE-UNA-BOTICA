-- =====================================================================
-- BOTICA BRISAS - Script 07: rol Técnico (versión 5.2)
-- Se ejecuta después de 01 a 04 y 06.
--
-- Dos roles fijos:
--   Administrador (usuario.rol = 'DUENO',         rol de BD rol_dueno)
--     Ve todas las ventas y todos los reportes; crea usuarios y asigna roles.
--   Técnico       (usuario.rol = 'RECEPCIONISTA', rol de BD rol_recepcionista)
--     Registra las entregas (ventas) y las compras (recepciones), consulta
--     productos, stock y kárdex, registra bajas y ajustes y da de alta
--     proveedores. Solo ve SUS ventas del DÍA.
--
--  [T1] El técnico registra proveedores.
--  [T2] El técnico registra bajas y ajustes; las devoluciones al proveedor
--       siguen siendo solo del administrador.
--  [T3] Seguridad por filas (RLS) en venta y detalle_venta: el técnico solo
--       ve sus ventas del día y solo registra ventas a su nombre.
--  [T4] El siguiente número de comprobante lo calcula una función de la base
--       (el técnico ya no ve todas las ventas para calcularlo).
--
-- El empleado de la sesión llega en botica.id_empleado (ver 06_mejoras.sql):
--     SELECT set_config('botica.id_empleado', '<id>', true);
-- =====================================================================

BEGIN;

-- ---------------------------------------------------------------------
-- [T1] Proveedores
-- ---------------------------------------------------------------------
GRANT INSERT ON proveedor TO rol_recepcionista;
GRANT USAGE ON SEQUENCE proveedor_id_proveedor_seq TO rol_recepcionista;

-- ---------------------------------------------------------------------
-- [T2] Bajas y ajustes (no devoluciones)
-- ---------------------------------------------------------------------
GRANT SELECT, INSERT ON movimiento_inventario TO rol_recepcionista;
GRANT USAGE ON SEQUENCE movimiento_inventario_id_movimiento_seq TO rol_recepcionista;

-- Sin SECURITY DEFINER: current_user es el rol que hace la operación.
-- El nombre empieza con "0" para que se ejecute antes que
-- trg_movimiento_actualiza_stock (los disparadores van en orden alfabético).
CREATE FUNCTION fn_movimiento_verifica_rol() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  IF NEW.tipo_movimiento = 'DEVOLUCION' AND NOT pg_has_role(current_user, 'rol_dueno', 'USAGE') THEN
    RAISE EXCEPTION 'Solo el administrador registra devoluciones al proveedor';
  END IF;
  RETURN NEW;
END;
$$;

CREATE TRIGGER trg_movimiento_0_verifica_rol
BEFORE INSERT ON movimiento_inventario
FOR EACH ROW EXECUTE FUNCTION fn_movimiento_verifica_rol();

-- ---------------------------------------------------------------------
-- [T4] Siguiente número de comprobante (B001-000217, F001-000037...)
-- SECURITY DEFINER: cuenta todas las ventas aunque el técnico no las vea.
-- ---------------------------------------------------------------------
CREATE FUNCTION fn_siguiente_comprobante(p_serie TEXT) RETURNS TEXT
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
  SELECT p_serie || '-' || lpad((COALESCE(MAX(split_part(numero_comprobante, '-', 2)::int), 0) + 1)::text, 6, '0')
    FROM venta
   WHERE numero_comprobante LIKE p_serie || '-%';
$$;

REVOKE EXECUTE ON FUNCTION fn_siguiente_comprobante(TEXT) FROM PUBLIC;
GRANT EXECUTE ON FUNCTION fn_siguiente_comprobante(TEXT) TO rol_dueno, rol_recepcionista;

-- ---------------------------------------------------------------------
-- [T3] Seguridad por filas (Row-Level Security)
-- El dueño de las tablas (postgres) y las funciones SECURITY DEFINER no se
-- ven afectados: las vistas de ganancias, el kárdex y los disparadores
-- siguen viendo todas las ventas.
-- ---------------------------------------------------------------------
ALTER TABLE venta ENABLE ROW LEVEL SECURITY;

CREATE POLICY pol_venta_administrador ON venta
  FOR ALL TO rol_dueno USING (true) WITH CHECK (true);

CREATE POLICY pol_venta_tecnico_ver ON venta
  FOR SELECT TO rol_recepcionista
  USING (id_empleado = fn_empleado_sesion()
         AND fecha_venta >= CURRENT_DATE AND fecha_venta < CURRENT_DATE + 1);

CREATE POLICY pol_venta_tecnico_registrar ON venta
  FOR INSERT TO rol_recepcionista
  WITH CHECK (id_empleado = fn_empleado_sesion());

ALTER TABLE detalle_venta ENABLE ROW LEVEL SECURITY;

CREATE POLICY pol_detalle_venta_administrador ON detalle_venta
  FOR ALL TO rol_dueno USING (true) WITH CHECK (true);

-- La subconsulta sobre venta también pasa por RLS: solo líneas de ventas visibles.
CREATE POLICY pol_detalle_venta_tecnico_ver ON detalle_venta
  FOR SELECT TO rol_recepcionista
  USING (EXISTS (SELECT 1 FROM venta v WHERE v.id_venta = detalle_venta.id_venta));

CREATE POLICY pol_detalle_venta_tecnico_registrar ON detalle_venta
  FOR INSERT TO rol_recepcionista
  WITH CHECK (EXISTS (SELECT 1 FROM venta v WHERE v.id_venta = detalle_venta.id_venta));

COMMIT;
