-- =====================================================================
-- BOTICA BRISAS - Inventario y ventas (versión 5)
-- Script 01: tablas, restricciones y disparadores (PostgreSQL 16 o superior)
--
-- Cambios respecto a la versión 4:
--  [CPP]   Costo promedio ponderado móvil en PRODUCTO; cada venta guarda
--          el costo vigente en ese momento (la ganancia ya no cambia hacia atrás).
--  [PRECIO] Si una compra sube el costo, el precio de venta sube solo hasta
--          cubrir el margen objetivo; todo cambio de precio queda en HISTORIAL_PRECIO.
--  [CIERRE] CIERRE_MENSUAL guarda la ganancia de cada mes; el año se arma con sus meses.
--  [PROMO] PROMOCION y PROMOCION_ALCANCE; la venta aplica sola la promoción vigente.
--  [ROLES] USUARIO para el login de la aplicación web (dueño / recepcionista).
--  [AUDIT] La anulación guarda quién, cuándo y por qué. Nadie puede editar
--          a mano stock_actual ni costo_promedio.
-- =====================================================================

-- ---------- Tablas sin claves foráneas ----------
CREATE TABLE categoria (
  id_categoria      SERIAL PRIMARY KEY,
  nombre_categoria  VARCHAR(60) NOT NULL UNIQUE
);

CREATE TABLE ubicacion (
  id_ubicacion  SERIAL PRIMARY KEY,
  zona          VARCHAR(40) NOT NULL,
  estante       VARCHAR(20) NOT NULL,
  CONSTRAINT uq_ubicacion UNIQUE (zona, estante)
);

CREATE TABLE laboratorio (
  id_laboratorio      SERIAL PRIMARY KEY,
  nombre_laboratorio  VARCHAR(60) NOT NULL UNIQUE
);

CREATE TABLE proveedor (
  id_proveedor  SERIAL PRIMARY KEY,
  ruc           CHAR(11) NOT NULL UNIQUE,
  razon_social  VARCHAR(100) NOT NULL,
  CONSTRAINT ck_proveedor_ruc CHECK (ruc ~ '^(10|15|17|20)[0-9]{9}$')
);

CREATE TABLE empleado (
  id_empleado      SERIAL PRIMARY KEY,
  dni              CHAR(8) NOT NULL UNIQUE,
  nombre_empleado  VARCHAR(100) NOT NULL,
  cargo            VARCHAR(40) NOT NULL,
  CONSTRAINT ck_empleado_dni CHECK (dni ~ '^[0-9]{8}$')
);

-- [ROLES] Cuenta de acceso a la aplicación web. La contraseña la cifra la
-- aplicación (bcrypt/argon2); aquí solo se guarda el hash.
CREATE TABLE usuario (
  id_usuario   SERIAL PRIMARY KEY,
  id_empleado  INT NOT NULL UNIQUE REFERENCES empleado (id_empleado),
  usuario      VARCHAR(30) NOT NULL UNIQUE,
  clave_hash   VARCHAR(255) NOT NULL,
  rol          VARCHAR(13) NOT NULL,
  activo       BOOLEAN NOT NULL DEFAULT TRUE,
  CONSTRAINT ck_usuario_rol CHECK (rol IN ('DUENO', 'RECEPCIONISTA'))
);

-- ---------- Tablas con claves foráneas ----------
CREATE TABLE producto (
  id_producto           SERIAL PRIMARY KEY,
  id_categoria          INT NOT NULL REFERENCES categoria (id_categoria),
  id_ubicacion          INT NOT NULL REFERENCES ubicacion (id_ubicacion),
  id_laboratorio        INT NOT NULL REFERENCES laboratorio (id_laboratorio),
  codigo_producto       VARCHAR(15) NOT NULL UNIQUE,
  nombre_producto       VARCHAR(100) NOT NULL,
  concentracion         VARCHAR(30),
  forma_farmaceutica    VARCHAR(30) NOT NULL,
  tipo_empaque          VARCHAR(20) NOT NULL,
  unidades_por_empaque  INT NOT NULL,
  registro_sanitario    VARCHAR(20) NOT NULL UNIQUE,
  precio_venta          DECIMAL(10,2) NOT NULL,           -- por empaque
  stock_minimo          INT NOT NULL DEFAULT 0,           -- en empaques
  costo_promedio        DECIMAL(12,4) NOT NULL DEFAULT 0, -- [CPP] lo calcula el disparador
  margen_objetivo       DECIMAL(4,2) NOT NULL DEFAULT 0.25, -- [PRECIO] 0.25 = 25 %
  CONSTRAINT ck_producto_unidades CHECK (unidades_por_empaque > 0),
  CONSTRAINT ck_producto_rs       CHECK (registro_sanitario ~ '^[A-Z]{1,3}-[0-9]{4,6}$'),
  CONSTRAINT ck_producto_precio   CHECK (precio_venta > 0),
  CONSTRAINT ck_producto_minimo   CHECK (stock_minimo >= 0),
  CONSTRAINT ck_producto_costo    CHECK (costo_promedio >= 0),
  CONSTRAINT ck_producto_margen   CHECK (margen_objetivo >= 0 AND margen_objetivo < 1)
);

-- [PRECIO] Cada cambio del precio de venta, manual o automático.
CREATE TABLE historial_precio (
  id_historial     SERIAL PRIMARY KEY,
  id_producto      INT NOT NULL REFERENCES producto (id_producto),
  precio_anterior  DECIMAL(10,2) NOT NULL,
  precio_nuevo     DECIMAL(10,2) NOT NULL,
  costo_promedio   DECIMAL(12,4) NOT NULL,   -- costo vigente al momento del cambio
  origen           VARCHAR(10) NOT NULL,     -- MANUAL o AUTOMATICO
  fecha_cambio     TIMESTAMP NOT NULL DEFAULT now(),
  usuario_bd       VARCHAR(63) NOT NULL DEFAULT current_user,
  CONSTRAINT ck_historial_origen CHECK (origen IN ('MANUAL', 'AUTOMATICO'))
);

CREATE TABLE lote (
  id_lote            SERIAL PRIMARY KEY,
  id_producto        INT NOT NULL REFERENCES producto (id_producto),
  numero_lote        VARCHAR(20) NOT NULL,
  fecha_vencimiento  DATE NOT NULL,
  stock_actual       INT NOT NULL DEFAULT 0,   -- en empaques; solo lo cambian los disparadores
  CONSTRAINT uq_lote_producto UNIQUE (id_producto, numero_lote),
  CONSTRAINT ck_lote_stock    CHECK (stock_actual >= 0)
);

CREATE TABLE recepcion (
  id_recepcion      SERIAL PRIMARY KEY,
  id_proveedor      INT NOT NULL REFERENCES proveedor (id_proveedor),
  id_empleado       INT NOT NULL REFERENCES empleado (id_empleado),
  fecha_recepcion   DATE NOT NULL,
  numero_documento  VARCHAR(20) NOT NULL,
  CONSTRAINT uq_recepcion_documento UNIQUE (id_proveedor, numero_documento),
  CONSTRAINT ck_recepcion_documento CHECK (numero_documento ~ '^[A-Z0-9]{4}-[0-9]{1,8}$')
);

CREATE TABLE detalle_recepcion (
  id_detalle_recepcion  SERIAL PRIMARY KEY,
  id_recepcion          INT NOT NULL REFERENCES recepcion (id_recepcion),
  id_lote               INT NOT NULL REFERENCES lote (id_lote),
  cantidad_recibida     INT NOT NULL,
  costo_unitario        DECIMAL(10,2) NOT NULL,   -- por empaque, según la factura
  CONSTRAINT uq_detalle_recepcion_lote UNIQUE (id_recepcion, id_lote),
  CONSTRAINT ck_detalle_cantidad CHECK (cantidad_recibida > 0),
  CONSTRAINT ck_detalle_precio   CHECK (costo_unitario > 0)
);

CREATE TABLE movimiento_inventario (
  id_movimiento     SERIAL PRIMARY KEY,
  id_lote           INT NOT NULL REFERENCES lote (id_lote),
  id_empleado       INT NOT NULL REFERENCES empleado (id_empleado),
  id_recepcion      INT,                       -- solo para DEVOLUCION
  tipo_movimiento   VARCHAR(12) NOT NULL,
  fecha_movimiento  TIMESTAMP NOT NULL,
  cantidad          INT NOT NULL,
  motivo            VARCHAR(150),              -- por qué se dio de baja, se devolvió o se ajustó
  CONSTRAINT ck_movimiento_tipo
    CHECK (tipo_movimiento IN ('ENTRADA', 'SALIDA', 'BAJA', 'DEVOLUCION')),
  CONSTRAINT ck_movimiento_cantidad CHECK (cantidad > 0),
  CONSTRAINT ck_movimiento_devolucion
    CHECK ((tipo_movimiento = 'DEVOLUCION') = (id_recepcion IS NOT NULL)),
  CONSTRAINT fk_movimiento_detalle FOREIGN KEY (id_recepcion, id_lote)
    REFERENCES detalle_recepcion (id_recepcion, id_lote)
);

-- ---------- Promociones ----------
-- [PROMO] Una promoción tiene vigencia y un descuento (porcentaje o monto
-- por empaque). Se aplica a productos sueltos o a categorías completas.
CREATE TABLE promocion (
  id_promocion    SERIAL PRIMARY KEY,
  nombre          VARCHAR(80) NOT NULL,      -- 'Día de la Madre 2027'
  tipo_descuento  VARCHAR(10) NOT NULL,      -- PORCENTAJE o MONTO
  valor           DECIMAL(10,2) NOT NULL,    -- 25.00 = 25 %  |  2.00 = S/ 2 por empaque
  fecha_inicio    DATE NOT NULL,
  fecha_fin       DATE NOT NULL,
  estado          VARCHAR(9) NOT NULL DEFAULT 'ACTIVA',
  id_empleado     INT NOT NULL REFERENCES empleado (id_empleado),  -- quién la creó
  fecha_registro  TIMESTAMP NOT NULL DEFAULT now(),
  CONSTRAINT ck_promocion_tipo   CHECK (tipo_descuento IN ('PORCENTAJE', 'MONTO')),
  CONSTRAINT ck_promocion_valor  CHECK (valor > 0 AND (tipo_descuento = 'MONTO' OR valor < 100)),
  CONSTRAINT ck_promocion_fechas CHECK (fecha_fin >= fecha_inicio),
  CONSTRAINT ck_promocion_estado CHECK (estado IN ('ACTIVA', 'CANCELADA'))
);

CREATE TABLE promocion_alcance (
  id_alcance    SERIAL PRIMARY KEY,
  id_promocion  INT NOT NULL REFERENCES promocion (id_promocion),
  id_categoria  INT REFERENCES categoria (id_categoria),
  id_producto   INT REFERENCES producto (id_producto),
  -- cada fila apunta a una categoría o a un producto, nunca a los dos
  CONSTRAINT ck_alcance_uno CHECK ((id_categoria IS NULL) <> (id_producto IS NULL)),
  CONSTRAINT uq_alcance_categoria UNIQUE (id_promocion, id_categoria),
  CONSTRAINT uq_alcance_producto  UNIQUE (id_promocion, id_producto)
);

-- ---------- Ventas ----------
CREATE TABLE venta (
  id_venta            SERIAL PRIMARY KEY,
  id_empleado         INT NOT NULL REFERENCES empleado (id_empleado),
  fecha_venta         TIMESTAMP NOT NULL,
  tipo_comprobante    VARCHAR(7) NOT NULL,
  numero_comprobante  VARCHAR(13) NOT NULL,
  documento_cliente   VARCHAR(11),
  estado              VARCHAR(8) NOT NULL DEFAULT 'EMITIDA',
  -- [AUDIT] datos de la anulación
  id_empleado_anula   INT REFERENCES empleado (id_empleado),
  fecha_anulacion     TIMESTAMP,
  motivo_anulacion    VARCHAR(150),
  CONSTRAINT uq_venta_comprobante UNIQUE (numero_comprobante),
  CONSTRAINT ck_venta_tipo   CHECK (tipo_comprobante IN ('BOLETA', 'FACTURA')),
  CONSTRAINT ck_venta_estado CHECK (estado IN ('EMITIDA', 'ANULADA')),
  CONSTRAINT ck_venta_numero CHECK (numero_comprobante ~ '^[BF][0-9]{3}-[0-9]{1,8}$'
                                    AND LEFT(numero_comprobante, 1) = LEFT(tipo_comprobante, 1)),
  CONSTRAINT ck_venta_cliente CHECK (
       (tipo_comprobante = 'FACTURA' AND documento_cliente IS NOT NULL
        AND documento_cliente ~ '^(10|15|17|20)[0-9]{9}$')
    OR (tipo_comprobante = 'BOLETA' AND (documento_cliente IS NULL
        OR documento_cliente ~ '^[0-9]{8}$'))),
  -- una venta anulada siempre dice quién, cuándo y por qué; una emitida, no
  CONSTRAINT ck_venta_anulacion CHECK (
    (estado = 'ANULADA') = (id_empleado_anula IS NOT NULL AND fecha_anulacion IS NOT NULL
                            AND motivo_anulacion IS NOT NULL))
);

CREATE TABLE detalle_venta (
  id_detalle_venta  SERIAL PRIMARY KEY,
  id_venta          INT NOT NULL REFERENCES venta (id_venta),
  id_lote           INT NOT NULL REFERENCES lote (id_lote),
  cantidad          INT NOT NULL,
  precio_lista      DECIMAL(10,2) NOT NULL,   -- precio del producto ese día (lo pone el disparador)
  precio_unitario   DECIMAL(10,2) NOT NULL,   -- precio cobrado por empaque
  id_promocion      INT REFERENCES promocion (id_promocion),  -- promoción aplicada, si hubo
  costo_unitario    DECIMAL(12,4) NOT NULL,   -- [CPP] costo promedio vigente al vender
  CONSTRAINT uq_detalle_venta_lote UNIQUE (id_venta, id_lote),
  CONSTRAINT ck_detalle_venta_cantidad CHECK (cantidad > 0),
  CONSTRAINT ck_detalle_venta_precio   CHECK (precio_unitario > 0)
);

-- ---------- Cierre de ganancias ----------
-- [CIERRE] Una fila por mes cerrado. El reporte anual suma sus meses.
CREATE TABLE cierre_mensual (
  anio          SMALLINT NOT NULL,
  mes           SMALLINT NOT NULL,
  comprobantes  INT NOT NULL,
  ingresos      DECIMAL(12,2) NOT NULL,
  descuentos    DECIMAL(12,2) NOT NULL,   -- lo que se dejó de cobrar frente al precio de lista
  costo_ventas  DECIMAL(12,2) NOT NULL,
  ganancia      DECIMAL(12,2) NOT NULL,
  id_empleado   INT NOT NULL REFERENCES empleado (id_empleado),  -- quién cerró
  fecha_cierre  TIMESTAMP NOT NULL DEFAULT now(),
  CONSTRAINT pk_cierre_mensual PRIMARY KEY (anio, mes),
  CONSTRAINT ck_cierre_mes CHECK (mes BETWEEN 1 AND 12)
);

-- =====================================================================
-- Disparadores
-- Las funciones son SECURITY DEFINER: corren con los permisos del dueño de
-- la base, así la recepcionista puede vender sin tener permiso para tocar
-- el stock directamente (ver script 04).
-- =====================================================================

-- 1) [CPP] Cada línea de recepción recalcula el costo promedio del producto,
--    sube el precio si hace falta y suma la cantidad al stock del lote.
--    costo_nuevo = (stock_actual * costo_anterior + cantidad * costo_compra)
--                  / (stock_actual + cantidad)
CREATE FUNCTION fn_recepcion_suma_stock() RETURNS trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
DECLARE
  v_producto  INT;
  v_stock     INT;
  v_costo     DECIMAL(12,4);
  v_precio    DECIMAL(10,2);
  v_margen    DECIMAL(4,2);
  v_nuevo     DECIMAL(12,4);
  v_sugerido  DECIMAL(10,2);
BEGIN
  SELECT id_producto INTO v_producto FROM lote WHERE id_lote = NEW.id_lote;

  -- bloquea el producto: dos recepciones a la vez no pueden pisarse el promedio
  SELECT costo_promedio, precio_venta, margen_objetivo
    INTO v_costo, v_precio, v_margen
    FROM producto WHERE id_producto = v_producto
    FOR UPDATE;

  SELECT COALESCE(SUM(stock_actual), 0) INTO v_stock
    FROM lote WHERE id_producto = v_producto;

  v_nuevo := ROUND((v_stock * v_costo + NEW.cantidad_recibida * NEW.costo_unitario)
                   / (v_stock + NEW.cantidad_recibida), 4);

  UPDATE producto SET costo_promedio = v_nuevo WHERE id_producto = v_producto;

  -- [PRECIO] precio mínimo para mantener el margen objetivo, redondeado
  -- hacia arriba a 10 céntimos. Solo sube; bajar el precio lo decide la dueña.
  v_sugerido := CEIL(v_nuevo / (1 - v_margen) * 10) / 10;
  IF v_sugerido > v_precio THEN
    PERFORM set_config('botica.origen_precio', 'AUTOMATICO', true);
    UPDATE producto SET precio_venta = v_sugerido WHERE id_producto = v_producto;
    PERFORM set_config('botica.origen_precio', '', true);
  END IF;

  UPDATE lote SET stock_actual = stock_actual + NEW.cantidad_recibida
   WHERE id_lote = NEW.id_lote;
  RETURN NEW;
END;
$$;

CREATE TRIGGER trg_recepcion_suma_stock
AFTER INSERT ON detalle_recepcion
FOR EACH ROW EXECUTE FUNCTION fn_recepcion_suma_stock();

-- 2) Cada movimiento valida y actualiza el stock antes de guardarse.
--    Con costo promedio, las salidas no cambian el promedio y las entradas
--    por ajuste entran al costo vigente, así que el promedio no se toca.
CREATE FUNCTION fn_movimiento_actualiza_stock() RETURNS trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
DECLARE
  v_stock     INT;
  v_recibido  INT;
  v_devuelto  INT;
BEGIN
  SELECT stock_actual INTO v_stock
    FROM lote WHERE id_lote = NEW.id_lote
    FOR UPDATE;

  IF NEW.tipo_movimiento = 'ENTRADA' THEN
    UPDATE lote SET stock_actual = stock_actual + NEW.cantidad
     WHERE id_lote = NEW.id_lote;
    RETURN NEW;
  END IF;

  IF NEW.cantidad > v_stock THEN
    RAISE EXCEPTION 'RN-08: el lote % tiene % unidades y se intenta retirar %',
      NEW.id_lote, v_stock, NEW.cantidad;
  END IF;

  IF NEW.tipo_movimiento = 'DEVOLUCION' THEN
    SELECT cantidad_recibida INTO v_recibido
      FROM detalle_recepcion
     WHERE id_recepcion = NEW.id_recepcion AND id_lote = NEW.id_lote;
    SELECT COALESCE(SUM(cantidad), 0) INTO v_devuelto
      FROM movimiento_inventario
     WHERE tipo_movimiento = 'DEVOLUCION'
       AND id_recepcion = NEW.id_recepcion AND id_lote = NEW.id_lote;
    IF v_devuelto + NEW.cantidad > v_recibido THEN
      RAISE EXCEPTION 'Se recibieron % unidades del lote % en la recepción % y ya se devolvieron %',
        v_recibido, NEW.id_lote, NEW.id_recepcion, v_devuelto;
    END IF;
  END IF;

  UPDATE lote SET stock_actual = stock_actual - NEW.cantidad
   WHERE id_lote = NEW.id_lote;
  RETURN NEW;
END;
$$;

CREATE TRIGGER trg_movimiento_actualiza_stock
BEFORE INSERT ON movimiento_inventario
FOR EACH ROW EXECUTE FUNCTION fn_movimiento_actualiza_stock();

-- 3) El historial no se modifica ni se borra.
CREATE FUNCTION fn_historial_inmutable() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  RAISE EXCEPTION 'No se permite % en %: registre un movimiento de ajuste o una anulación',
    TG_OP, TG_TABLE_NAME;
END;
$$;

CREATE TRIGGER trg_detalle_inmutable
BEFORE UPDATE OR DELETE ON detalle_recepcion
FOR EACH ROW EXECUTE FUNCTION fn_historial_inmutable();

CREATE TRIGGER trg_movimiento_inmutable
BEFORE UPDATE OR DELETE ON movimiento_inventario
FOR EACH ROW EXECUTE FUNCTION fn_historial_inmutable();

CREATE TRIGGER trg_detalle_venta_inmutable
BEFORE UPDATE OR DELETE ON detalle_venta
FOR EACH ROW EXECUTE FUNCTION fn_historial_inmutable();

CREATE TRIGGER trg_historial_precio_inmutable
BEFORE UPDATE OR DELETE ON historial_precio
FOR EACH ROW EXECUTE FUNCTION fn_historial_inmutable();

CREATE TRIGGER trg_cierre_inmutable
BEFORE UPDATE OR DELETE ON cierre_mensual
FOR EACH ROW EXECUTE FUNCTION fn_historial_inmutable();

-- 4) [AUDIT] stock_actual y costo_promedio son datos derivados: solo los
--    cambian los disparadores (profundidad >= 2), nunca un UPDATE directo.
CREATE FUNCTION fn_protege_stock() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  IF pg_trigger_depth() < 2 AND NEW.stock_actual IS DISTINCT FROM OLD.stock_actual THEN
    RAISE EXCEPTION 'stock_actual no se edita a mano: registre un movimiento de ajuste';
  END IF;
  RETURN NEW;
END;
$$;

CREATE TRIGGER trg_lote_protege_stock
BEFORE UPDATE ON lote
FOR EACH ROW EXECUTE FUNCTION fn_protege_stock();

CREATE FUNCTION fn_protege_costo() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  IF pg_trigger_depth() < 2 AND NEW.costo_promedio IS DISTINCT FROM OLD.costo_promedio THEN
    RAISE EXCEPTION 'costo_promedio no se edita a mano: lo calcula cada recepción';
  END IF;
  RETURN NEW;
END;
$$;

CREATE TRIGGER trg_producto_protege_costo
BEFORE UPDATE ON producto
FOR EACH ROW EXECUTE FUNCTION fn_protege_costo();

-- Un lote nuevo nace con stock 0 aunque se envíe otro valor.
CREATE FUNCTION fn_lote_nace_en_cero() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  NEW.stock_actual := 0;
  RETURN NEW;
END;
$$;

CREATE TRIGGER trg_lote_nace_en_cero
BEFORE INSERT ON lote
FOR EACH ROW EXECUTE FUNCTION fn_lote_nace_en_cero();

-- Un producto nuevo nace con costo 0; la primera recepción lo fija.
CREATE FUNCTION fn_producto_nace_sin_costo() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  NEW.costo_promedio := 0;
  RETURN NEW;
END;
$$;

CREATE TRIGGER trg_producto_nace_sin_costo
BEFORE INSERT ON producto
FOR EACH ROW EXECUTE FUNCTION fn_producto_nace_sin_costo();

-- 5) [PRECIO] Todo cambio de precio de venta queda registrado.
CREATE FUNCTION fn_historial_precio() RETURNS trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
  INSERT INTO historial_precio (id_producto, precio_anterior, precio_nuevo,
                                costo_promedio, origen)
  VALUES (NEW.id_producto, OLD.precio_venta, NEW.precio_venta, NEW.costo_promedio,
          COALESCE(NULLIF(current_setting('botica.origen_precio', true), ''), 'MANUAL'));
  RETURN NEW;
END;
$$;

CREATE TRIGGER trg_historial_precio
AFTER UPDATE OF precio_venta ON producto
FOR EACH ROW WHEN (NEW.precio_venta IS DISTINCT FROM OLD.precio_venta)
EXECUTE FUNCTION fn_historial_precio();

-- 6) [CIERRE] No se registran ventas en un mes ya cerrado.
CREATE FUNCTION fn_venta_mes_abierto() RETURNS trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
  IF EXISTS (SELECT 1 FROM cierre_mensual
              WHERE anio = EXTRACT(YEAR FROM NEW.fecha_venta)
                AND mes  = EXTRACT(MONTH FROM NEW.fecha_venta)) THEN
    RAISE EXCEPTION 'El mes %-% ya está cerrado: no se pueden registrar ventas en él',
      EXTRACT(YEAR FROM NEW.fecha_venta), EXTRACT(MONTH FROM NEW.fecha_venta);
  END IF;
  RETURN NEW;
END;
$$;

CREATE TRIGGER trg_venta_mes_abierto
BEFORE INSERT ON venta
FOR EACH ROW EXECUTE FUNCTION fn_venta_mes_abierto();

-- 7) Cada línea de venta valida el lote, aplica la promoción vigente,
--    guarda el costo del momento y descuenta el stock.
CREATE FUNCTION fn_venta_descuenta_stock() RETURNS trigger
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
    -- [PROMO] la promoción vigente que deje el precio más bajo para el cliente,
    -- sea por el producto o por su categoría. Las promociones no se suman.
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
    -- precio escrito a mano (descuento del vendedor): no se marca promoción
    NEW.id_promocion := NULL;
  END IF;

  UPDATE lote SET stock_actual = stock_actual - NEW.cantidad
   WHERE id_lote = NEW.id_lote;
  RETURN NEW;
END;
$$;

CREATE TRIGGER trg_venta_descuenta_stock
BEFORE INSERT ON detalle_venta
FOR EACH ROW EXECUTE FUNCTION fn_venta_descuenta_stock();

-- 8) Una venta solo pasa de EMITIDA a ANULADA, en un mes abierto, y con
--    responsable y motivo. Al anularse, las unidades vuelven a sus lotes.
CREATE FUNCTION fn_venta_anulacion() RETURNS trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
  IF TG_OP = 'DELETE' THEN
    RAISE EXCEPTION 'Una venta no se borra: se anula';
  END IF;

  IF NEW.id_empleado        IS DISTINCT FROM OLD.id_empleado
  OR NEW.fecha_venta        IS DISTINCT FROM OLD.fecha_venta
  OR NEW.tipo_comprobante   IS DISTINCT FROM OLD.tipo_comprobante
  OR NEW.numero_comprobante IS DISTINCT FROM OLD.numero_comprobante
  OR NEW.documento_cliente  IS DISTINCT FROM OLD.documento_cliente
  OR NOT (OLD.estado = 'EMITIDA' AND NEW.estado = 'ANULADA') THEN
    RAISE EXCEPTION 'Solo se permite anular una venta emitida';
  END IF;

  IF EXISTS (SELECT 1 FROM cierre_mensual
              WHERE anio = EXTRACT(YEAR FROM OLD.fecha_venta)
                AND mes  = EXTRACT(MONTH FROM OLD.fecha_venta)) THEN
    RAISE EXCEPTION 'La venta % es de un mes cerrado y ya no se puede anular',
      OLD.numero_comprobante;
  END IF;

  NEW.fecha_anulacion := COALESCE(NEW.fecha_anulacion, now());

  UPDATE lote l SET stock_actual = l.stock_actual + d.cantidad
    FROM detalle_venta d
   WHERE d.id_venta = NEW.id_venta AND l.id_lote = d.id_lote;
  RETURN NEW;
END;
$$;

CREATE TRIGGER trg_venta_anulacion
BEFORE UPDATE OR DELETE ON venta
FOR EACH ROW EXECUTE FUNCTION fn_venta_anulacion();

-- =====================================================================
-- [CIERRE] Procedimiento de cierre de mes (lo ejecuta la dueña)
-- =====================================================================
CREATE PROCEDURE sp_cerrar_mes(p_anio INT, p_mes INT, p_id_empleado INT)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
  IF make_date(p_anio, p_mes, 1) + INTERVAL '1 month' > CURRENT_DATE THEN
    RAISE EXCEPTION 'El mes %-% aún no termina', p_anio, p_mes;
  END IF;

  INSERT INTO cierre_mensual (anio, mes, comprobantes, ingresos, descuentos,
                              costo_ventas, ganancia, id_empleado)
  SELECT p_anio, p_mes,
         COUNT(DISTINCT v.id_venta),
         COALESCE(SUM(d.cantidad * d.precio_unitario), 0),
         COALESCE(SUM(d.cantidad * (d.precio_lista - d.precio_unitario)), 0),
         COALESCE(ROUND(SUM(d.cantidad * d.costo_unitario), 2), 0),
         COALESCE(ROUND(SUM(d.cantidad * (d.precio_unitario - d.costo_unitario)), 2), 0),
         p_id_empleado
    FROM venta v
    JOIN detalle_venta d ON d.id_venta = v.id_venta
   WHERE v.estado = 'EMITIDA'
     AND v.fecha_venta >= make_date(p_anio, p_mes, 1)
     AND v.fecha_venta <  make_date(p_anio, p_mes, 1) + INTERVAL '1 month';
  -- si el mes ya estaba cerrado, la clave primaria (anio, mes) rechaza el INSERT
END;
$$;
