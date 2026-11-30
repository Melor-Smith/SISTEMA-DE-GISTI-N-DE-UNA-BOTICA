-- =====================================================================
-- BOTICA BRISAS - Script 06: mejoras de la versión 5.1
-- Se ejecuta DESPUÉS de los scripts 01 a 04 (el 05 es solo de pruebas).
-- Corrige los siete puntos de mejora de la sección 9.3 del informe y da
-- al rol vendedor los dos permisos que necesita la aplicación web.
--
--  [M1] El precio escrito a mano debe estar entre el costo y el precio de lista.
--  [M2] No se agregan líneas a una venta de un mes cerrado.
--  [M3] La fecha de la venta la pone la base (now()) y no puede ser futura.
--  [M4] El historial de precios guarda qué empleado hizo el cambio.
--  [M5] Todo movimiento de inventario lleva motivo.
--  [M6] v_ganancia_promocion no pierde las promociones con ventas anuladas.
--  [M7] Los cambios de vencimiento de un lote quedan registrados.
--  [P1] El vendedor puede registrar lotes nuevos al recibir mercadería.
--  [P2] El vendedor puede leer el precio aplicado en cada línea de venta.
--
-- La aplicación indica el empleado de cada operación con:
--     SELECT set_config('botica.id_empleado', '<id>', true);
-- dentro de la misma transacción en que hace SET LOCAL ROLE.
-- =====================================================================

BEGIN;

-- ---------------------------------------------------------------------
-- Función auxiliar: empleado de la sesión (NULL si no se indicó)
-- ---------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_empleado_sesion() RETURNS INT
LANGUAGE sql STABLE AS $$
  SELECT NULLIF(current_setting('botica.id_empleado', true), '')::INT;
$$;

-- ---------------------------------------------------------------------
-- [M3] Fecha de venta y de movimiento por defecto, y nada de ventas futuras.
--      Se admiten 5 minutos de diferencia entre relojes.
-- ---------------------------------------------------------------------
ALTER TABLE venta                 ALTER COLUMN fecha_venta      SET DEFAULT now();
ALTER TABLE movimiento_inventario ALTER COLUMN fecha_movimiento SET DEFAULT now();

CREATE OR REPLACE FUNCTION fn_venta_mes_abierto() RETURNS trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
  IF NEW.fecha_venta > now() + INTERVAL '5 minutes' THEN
    RAISE EXCEPTION 'La fecha de la venta (%) no puede ser futura',
      to_char(NEW.fecha_venta, 'YYYY-MM-DD HH24:MI');
  END IF;

  IF EXISTS (SELECT 1 FROM cierre_mensual
              WHERE anio = EXTRACT(YEAR FROM NEW.fecha_venta)
                AND mes  = EXTRACT(MONTH FROM NEW.fecha_venta)) THEN
    RAISE EXCEPTION 'El mes %-% ya está cerrado: no se pueden registrar ventas en él',
      EXTRACT(YEAR FROM NEW.fecha_venta), EXTRACT(MONTH FROM NEW.fecha_venta);
  END IF;
  RETURN NEW;
END;
$$;

-- ---------------------------------------------------------------------
-- [M1] y [M2] Línea de venta: mes abierto y precio manual con límites.
--      El mensaje no muestra el costo, porque el vendedor no debe verlo.
-- ---------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_venta_descuenta_stock() RETURNS trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
DECLARE
  v_stock        INT;
  v_vence        DATE;
  v_precio       DECIMAL(10,2);
  v_costo        DECIMAL(12,4);
  v_producto     INT;
  v_categoria    INT;
  v_fecha_venta  TIMESTAMP;
  v_estado       VARCHAR(8);
BEGIN
  SELECT fecha_venta, estado INTO v_fecha_venta, v_estado
    FROM venta WHERE id_venta = NEW.id_venta;

  IF v_estado = 'ANULADA' THEN
    RAISE EXCEPTION 'La venta % está anulada', NEW.id_venta;
  END IF;

  -- [M2] una venta de un mes cerrado ya no admite líneas nuevas
  IF EXISTS (SELECT 1 FROM cierre_mensual
              WHERE anio = EXTRACT(YEAR FROM v_fecha_venta)
                AND mes  = EXTRACT(MONTH FROM v_fecha_venta)) THEN
    RAISE EXCEPTION 'La venta % es de un mes cerrado: no se le pueden agregar productos',
      NEW.id_venta;
  END IF;

  SELECT l.stock_actual, l.fecha_vencimiento, p.precio_venta, p.costo_promedio,
         p.id_producto, p.id_categoria
    INTO v_stock, v_vence, v_precio, v_costo, v_producto, v_categoria
    FROM lote l JOIN producto p ON p.id_producto = l.id_producto
   WHERE l.id_lote = NEW.id_lote
     FOR UPDATE OF l;

  IF v_vence < v_fecha_venta::date THEN                       -- RN-19
    RAISE EXCEPTION 'RN-19: el lote % venció el % y no se puede vender',
      NEW.id_lote, v_vence;
  END IF;

  IF NEW.cantidad > v_stock THEN                              -- RN-08
    RAISE EXCEPTION 'RN-08: el lote % tiene % unidades y se intenta vender %',
      NEW.id_lote, v_stock, NEW.cantidad;
  END IF;

  NEW.precio_lista   := v_precio;
  NEW.costo_unitario := v_costo;                              -- [CPP] costo congelado

  IF NEW.precio_unitario IS NULL THEN
    -- [PROMO] la promoción vigente que deje el precio más bajo para el cliente
    SELECT pr.id_promocion,
           CASE pr.tipo_descuento
             WHEN 'PORCENTAJE' THEN ROUND(v_precio * (1 - pr.valor / 100), 2)
             ELSE v_precio - pr.valor END
      INTO NEW.id_promocion, NEW.precio_unitario
      FROM promocion pr
      JOIN promocion_alcance a ON a.id_promocion = pr.id_promocion
     WHERE pr.estado = 'ACTIVA'
       AND v_fecha_venta::date BETWEEN pr.fecha_inicio AND pr.fecha_fin
       AND (a.id_producto = v_producto OR a.id_categoria = v_categoria)
     ORDER BY 2, pr.id_promocion
     LIMIT 1;

    IF NOT FOUND THEN                                         -- RN-20
      NEW.precio_unitario := v_precio;
      NEW.id_promocion    := NULL;
    ELSIF NEW.precio_unitario <= 0 THEN
      RAISE EXCEPTION 'La promoción % deja el precio de % en cero o menos',
        NEW.id_promocion, v_producto;
    END IF;
  ELSE
    -- [M1] precio escrito a mano: no supera la lista ni baja del costo
    IF NEW.precio_unitario > v_precio OR NEW.precio_unitario < v_costo THEN
      RAISE EXCEPTION 'RN-20: el precio manual S/ % no puede superar el precio de lista (S/ %) ni quedar por debajo del costo del producto',
        NEW.precio_unitario, v_precio;
    END IF;
    NEW.id_promocion := NULL;
  END IF;

  UPDATE lote SET stock_actual = stock_actual - NEW.cantidad
   WHERE id_lote = NEW.id_lote;
  RETURN NEW;
END;
$$;

-- ---------------------------------------------------------------------
-- [M4] El historial de precios guarda el empleado que hizo el cambio
-- ---------------------------------------------------------------------
ALTER TABLE historial_precio
  ADD COLUMN id_empleado INT REFERENCES empleado (id_empleado);

CREATE OR REPLACE FUNCTION fn_historial_precio() RETURNS trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
  INSERT INTO historial_precio (id_producto, precio_anterior, precio_nuevo,
                                costo_promedio, origen, id_empleado)
  VALUES (NEW.id_producto, OLD.precio_venta, NEW.precio_venta, NEW.costo_promedio,
          COALESCE(NULLIF(current_setting('botica.origen_precio', true), ''), 'MANUAL'),
          fn_empleado_sesion());
  RETURN NEW;
END;
$$;

-- ---------------------------------------------------------------------
-- [M5] Todo movimiento lleva motivo (los datos actuales ya lo tienen)
-- ---------------------------------------------------------------------
ALTER TABLE movimiento_inventario ALTER COLUMN motivo SET NOT NULL;
ALTER TABLE movimiento_inventario
  ADD CONSTRAINT ck_movimiento_motivo CHECK (length(trim(motivo)) > 0);

-- ---------------------------------------------------------------------
-- [M6] Las ventas anuladas se filtran en la unión, no en el WHERE
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_ganancia_promocion AS
SELECT pr.nombre AS promocion, pr.fecha_inicio, pr.fecha_fin,
       COUNT(d.id_detalle_venta) AS lineas_vendidas,
       COALESCE(SUM(d.cantidad), 0) AS empaques,
       COALESCE(SUM(d.cantidad * d.precio_unitario), 0) AS ingresos,
       COALESCE(SUM(d.cantidad * (d.precio_lista - d.precio_unitario)), 0) AS descuento_otorgado,
       COALESCE(ROUND(SUM(d.cantidad * (d.precio_unitario - d.costo_unitario)), 2), 0) AS ganancia
FROM promocion pr
LEFT JOIN detalle_venta d
       ON d.id_promocion = pr.id_promocion
      AND EXISTS (SELECT 1 FROM venta v
                   WHERE v.id_venta = d.id_venta AND v.estado = 'EMITIDA')
GROUP BY pr.id_promocion;

-- ---------------------------------------------------------------------
-- [M7] Historial de cambios de vencimiento
-- ---------------------------------------------------------------------
CREATE TABLE historial_vencimiento (
  id_historial_venc  SERIAL PRIMARY KEY,
  id_lote            INT  NOT NULL REFERENCES lote (id_lote),
  fecha_anterior     DATE NOT NULL,
  fecha_nueva        DATE NOT NULL,
  id_empleado        INT  REFERENCES empleado (id_empleado),
  fecha_cambio       TIMESTAMP NOT NULL DEFAULT now(),
  usuario_bd         VARCHAR(63) NOT NULL DEFAULT session_user
);

CREATE FUNCTION fn_historial_vencimiento() RETURNS trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
  INSERT INTO historial_vencimiento (id_lote, fecha_anterior, fecha_nueva, id_empleado)
  VALUES (NEW.id_lote, OLD.fecha_vencimiento, NEW.fecha_vencimiento, fn_empleado_sesion());
  RETURN NEW;
END;
$$;

CREATE TRIGGER trg_historial_vencimiento
AFTER UPDATE OF fecha_vencimiento ON lote
FOR EACH ROW WHEN (NEW.fecha_vencimiento IS DISTINCT FROM OLD.fecha_vencimiento)
EXECUTE FUNCTION fn_historial_vencimiento();

CREATE TRIGGER trg_historial_vencimiento_inmutable
BEFORE UPDATE OR DELETE ON historial_vencimiento
FOR EACH ROW EXECUTE FUNCTION fn_historial_inmutable();

GRANT SELECT ON historial_vencimiento TO rol_dueno;

-- ---------------------------------------------------------------------
-- [P1] y [P2] Permisos que necesita el rol vendedor
-- ---------------------------------------------------------------------
GRANT INSERT ON lote TO rol_recepcionista;
GRANT USAGE ON SEQUENCE lote_id_lote_seq TO rol_recepcionista;
GRANT SELECT (id_detalle_venta, id_venta, id_lote, cantidad,
              precio_lista, precio_unitario, id_promocion)
      ON detalle_venta TO rol_recepcionista;

COMMIT;
