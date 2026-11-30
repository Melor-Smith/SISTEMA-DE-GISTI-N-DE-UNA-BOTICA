-- =====================================================================
-- BOTICA BRISAS - Script 03: vistas (versión 5)
-- Operativas (las ve la recepcionista): 1 a 4 y 9.
-- Gerenciales (solo la dueña): 5 a 8 y 10.
-- =====================================================================

-- Vista 1: stock por producto. Ahora separa lo que se puede vender (sin vencidos).
CREATE VIEW v_stock_producto AS
SELECT p.codigo_producto,
       p.nombre_producto || COALESCE(' ' || p.concentracion, '') AS producto,
       c.nombre_categoria AS categoria,
       u.zona || ' - ' || u.estante AS ubicacion,
       COALESCE(SUM(l.stock_actual), 0) AS stock_total,
       COALESCE(SUM(l.stock_actual) FILTER (WHERE l.fecha_vencimiento >= CURRENT_DATE), 0)
         AS stock_vendible,
       p.stock_minimo,
       CASE WHEN COALESCE(SUM(l.stock_actual) FILTER (WHERE l.fecha_vencimiento >= CURRENT_DATE), 0) = 0
              THEN 'AGOTADO'
            WHEN COALESCE(SUM(l.stock_actual) FILTER (WHERE l.fecha_vencimiento >= CURRENT_DATE), 0)
                 < p.stock_minimo THEN 'STOCK BAJO'
            ELSE 'NORMAL' END AS estado
FROM producto p
JOIN categoria c ON c.id_categoria = p.id_categoria
JOIN ubicacion u ON u.id_ubicacion = p.id_ubicacion
LEFT JOIN lote l ON l.id_producto = p.id_producto
GROUP BY p.id_producto, c.nombre_categoria, u.zona, u.estante;

-- Vista 2: lotes con stock que vencen en los próximos 90 días (o ya vencieron).
CREATE VIEW v_lotes_por_vencer AS
SELECT p.codigo_producto || '-' || l.numero_lote AS codigo_lote,
       p.nombre_producto || COALESCE(' ' || p.concentracion, '') AS producto,
       l.fecha_vencimiento,
       l.fecha_vencimiento - CURRENT_DATE AS dias_restantes,
       l.stock_actual
FROM lote l
JOIN producto p ON p.id_producto = l.id_producto
WHERE l.stock_actual > 0
  AND l.fecha_vencimiento <= CURRENT_DATE + 90;

-- Vista 3: detalle de cada recepción con su subtotal.
CREATE VIEW v_detalle_recepcion AS
SELECT r.numero_documento, r.fecha_recepcion,
       pr.razon_social AS proveedor,
       p.codigo_producto || '-' || l.numero_lote AS codigo_lote,
       d.cantidad_recibida, d.costo_unitario,
       d.cantidad_recibida * d.costo_unitario AS subtotal
FROM detalle_recepcion d
JOIN recepcion r  ON r.id_recepcion = d.id_recepcion
JOIN proveedor pr ON pr.id_proveedor = r.id_proveedor
JOIN lote l       ON l.id_lote = d.id_lote
JOIN producto p   ON p.id_producto = l.id_producto;

-- Vista 4: kárdex por lote (sin cambios de lógica; ahora muestra el motivo).
CREATE VIEW v_kardex AS
WITH operaciones AS (
  SELECT d.id_lote, r.fecha_recepcion::timestamp AS fecha, 'RECEPCION' AS operacion,
         r.numero_documento AS documento, pr.razon_social AS proveedor,
         d.cantidad_recibida AS cantidad, e.nombre_empleado AS responsable,
         NULL::varchar AS motivo, 1 AS prioridad, d.id_detalle_recepcion AS id
  FROM detalle_recepcion d
  JOIN recepcion r  ON r.id_recepcion = d.id_recepcion
  JOIN proveedor pr ON pr.id_proveedor = r.id_proveedor
  JOIN empleado e   ON e.id_empleado = r.id_empleado
  UNION ALL
  SELECT dv.id_lote, v.fecha_venta, 'VENTA', v.numero_comprobante, NULL,
         -dv.cantidad, e.nombre_empleado, NULL, 2, dv.id_detalle_venta
  FROM detalle_venta dv
  JOIN venta v    ON v.id_venta = dv.id_venta AND v.estado = 'EMITIDA'
  JOIN empleado e ON e.id_empleado = v.id_empleado
  UNION ALL
  SELECT m.id_lote, m.fecha_movimiento, m.tipo_movimiento, r.numero_documento,
         pr.razon_social,
         CASE WHEN m.tipo_movimiento = 'ENTRADA' THEN m.cantidad ELSE -m.cantidad END,
         e.nombre_empleado, m.motivo, 3, m.id_movimiento
  FROM movimiento_inventario m
  JOIN empleado e        ON e.id_empleado = m.id_empleado
  LEFT JOIN recepcion r  ON r.id_recepcion = m.id_recepcion
  LEFT JOIN proveedor pr ON pr.id_proveedor = r.id_proveedor
)
SELECT o.fecha,
       p.codigo_producto || '-' || l.numero_lote AS codigo_lote,
       o.operacion, o.documento, o.proveedor,
       GREATEST(o.cantidad, 0) AS entrada,
       GREATEST(-o.cantidad, 0) AS salida,
       SUM(o.cantidad) OVER (PARTITION BY o.id_lote
                             ORDER BY o.fecha, o.prioridad, o.id) AS saldo,
       o.responsable, o.motivo
FROM operaciones o
JOIN lote l     ON l.id_lote = o.id_lote
JOIN producto p ON p.id_producto = l.id_producto;

-- Vista 5: valorización con costo promedio ponderado móvil (CPP).
-- precio_minimo = precio que mantiene el margen objetivo con el costo de hoy.
CREATE VIEW v_valorizacion_producto AS
SELECT p.codigo_producto, p.nombre_producto,
       COALESCE(SUM(l.stock_actual), 0) AS stock_total,
       ROUND(p.costo_promedio, 2) AS costo_promedio,
       p.precio_venta,
       ROUND((p.precio_venta - p.costo_promedio) / p.precio_venta * 100, 1) AS margen_pct,
       ROUND(p.margen_objetivo * 100, 0) AS margen_objetivo_pct,
       CEIL(p.costo_promedio / (1 - p.margen_objetivo) * 10) / 10 AS precio_minimo,
       ROUND(COALESCE(SUM(l.stock_actual), 0) * p.costo_promedio, 2) AS valor_costo,
       COALESCE(SUM(l.stock_actual), 0) * p.precio_venta AS valor_venta,
       ROUND(COALESCE(SUM(l.stock_actual), 0) * (p.precio_venta - p.costo_promedio), 2)
         AS ganancia_potencial,
       CASE WHEN p.costo_promedio = 0 THEN 'SIN COMPRAS'
            WHEN p.precio_venta <= p.costo_promedio THEN 'PRECIO BAJO EL COSTO'
            WHEN (p.precio_venta - p.costo_promedio) / p.precio_venta < p.margen_objetivo
              THEN 'MARGEN BAJO'
            ELSE 'CORRECTO' END AS revision_precio
FROM producto p
LEFT JOIN lote l ON l.id_producto = p.id_producto
GROUP BY p.id_producto;

-- Vista 6: ganancia de cada línea de venta, con el costo congelado al vender.
CREATE VIEW v_ganancia_venta AS
SELECT v.fecha_venta, v.numero_comprobante,
       p.codigo_producto, p.nombre_producto, l.numero_lote,
       d.cantidad, d.precio_lista, d.precio_unitario,
       pr.nombre AS promocion,
       ROUND(d.costo_unitario, 2) AS costo_unitario,
       d.cantidad * d.precio_unitario AS ingreso,
       d.cantidad * (d.precio_lista - d.precio_unitario) AS descuento,
       ROUND(d.cantidad * d.costo_unitario, 2) AS costo_total,
       ROUND(d.cantidad * (d.precio_unitario - d.costo_unitario), 2) AS ganancia,
       ROUND((d.precio_unitario - d.costo_unitario) / d.precio_unitario * 100, 1) AS margen_pct,
       e.nombre_empleado AS vendedor
FROM detalle_venta d
JOIN venta v      ON v.id_venta = d.id_venta AND v.estado = 'EMITIDA'
JOIN lote l       ON l.id_lote = d.id_lote
JOIN producto p   ON p.id_producto = l.id_producto
JOIN empleado e   ON e.id_empleado = v.id_empleado
LEFT JOIN promocion pr ON pr.id_promocion = d.id_promocion;

-- Vista 7: ganancia por mes. Los meses cerrados salen de CIERRE_MENSUAL
-- (no cambian nunca); el mes en curso se calcula en vivo.
CREATE VIEW v_ganancia_mensual AS
SELECT anio, mes, 'CERRADO' AS estado, comprobantes, ingresos, descuentos,
       costo_ventas, ganancia,
       ROUND(ganancia / NULLIF(ingresos, 0) * 100, 1) AS margen_pct
FROM cierre_mensual
UNION ALL
SELECT EXTRACT(YEAR FROM v.fecha_venta)::smallint,
       EXTRACT(MONTH FROM v.fecha_venta)::smallint,
       'ABIERTO',
       COUNT(DISTINCT v.id_venta)::int,
       SUM(d.cantidad * d.precio_unitario),
       SUM(d.cantidad * (d.precio_lista - d.precio_unitario)),
       ROUND(SUM(d.cantidad * d.costo_unitario), 2),
       ROUND(SUM(d.cantidad * (d.precio_unitario - d.costo_unitario)), 2),
       ROUND(SUM(d.cantidad * (d.precio_unitario - d.costo_unitario))
             / SUM(d.cantidad * d.precio_unitario) * 100, 1)
FROM venta v
JOIN detalle_venta d ON d.id_venta = v.id_venta
WHERE v.estado = 'EMITIDA'
  AND NOT EXISTS (SELECT 1 FROM cierre_mensual c
                   WHERE c.anio = EXTRACT(YEAR FROM v.fecha_venta)
                     AND c.mes  = EXTRACT(MONTH FROM v.fecha_venta))
GROUP BY 1, 2;

-- Vista 8: ganancia por año = suma de sus meses.
CREATE VIEW v_ganancia_anual AS
SELECT anio,
       COUNT(*) FILTER (WHERE estado = 'CERRADO') AS meses_cerrados,
       COUNT(*) FILTER (WHERE estado = 'ABIERTO') AS meses_abiertos,
       SUM(comprobantes) AS comprobantes,
       SUM(ingresos)     AS ingresos,
       SUM(descuentos)   AS descuentos,
       SUM(costo_ventas) AS costo_ventas,
       SUM(ganancia)     AS ganancia,
       ROUND(SUM(ganancia) / NULLIF(SUM(ingresos), 0) * 100, 1) AS margen_pct
FROM v_ganancia_mensual
GROUP BY anio;

-- Vista 9: promociones vigentes hoy y a qué aplican (para el mostrador).
CREATE VIEW v_promociones_vigentes AS
SELECT pr.id_promocion, pr.nombre, pr.tipo_descuento, pr.valor,
       pr.fecha_inicio, pr.fecha_fin,
       COALESCE('Categoría: ' || c.nombre_categoria,
                'Producto: ' || p.codigo_producto || ' ' || p.nombre_producto) AS aplica_a
FROM promocion pr
JOIN promocion_alcance a ON a.id_promocion = pr.id_promocion
LEFT JOIN categoria c ON c.id_categoria = a.id_categoria
LEFT JOIN producto p  ON p.id_producto = a.id_producto
WHERE pr.estado = 'ACTIVA'
  AND CURRENT_DATE BETWEEN pr.fecha_inicio AND pr.fecha_fin;

-- Vista 10: resultado de cada promoción (¿valió la pena?).
CREATE VIEW v_ganancia_promocion AS
SELECT pr.nombre AS promocion, pr.fecha_inicio, pr.fecha_fin,
       COUNT(d.id_detalle_venta) AS lineas_vendidas,
       COALESCE(SUM(d.cantidad), 0) AS empaques,
       COALESCE(SUM(d.cantidad * d.precio_unitario), 0) AS ingresos,
       COALESCE(SUM(d.cantidad * (d.precio_lista - d.precio_unitario)), 0) AS descuento_otorgado,
       COALESCE(ROUND(SUM(d.cantidad * (d.precio_unitario - d.costo_unitario)), 2), 0) AS ganancia
FROM promocion pr
LEFT JOIN detalle_venta d ON d.id_promocion = pr.id_promocion
LEFT JOIN venta v ON v.id_venta = d.id_venta
WHERE v.id_venta IS NULL OR v.estado = 'EMITIDA'
GROUP BY pr.id_promocion;
