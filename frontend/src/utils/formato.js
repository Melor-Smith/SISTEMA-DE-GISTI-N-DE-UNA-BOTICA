const moneda = new Intl.NumberFormat('es-PE', { style: 'currency', currency: 'PEN', minimumFractionDigits: 2 });
const numeroFmt = new Intl.NumberFormat('es-PE', { maximumFractionDigits: 2 });

export const MESES = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
export const MESES_LARGOS = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto',
  'septiembre', 'octubre', 'noviembre', 'diciembre'];

/** S/ 2,880.15 */
export const soles = (n) => (n === null || n === undefined || n === '' ? '—' : moneda.format(Number(n)));

export const numero = (n) => (n === null || n === undefined || n === '' ? '—' : numeroFmt.format(Number(n)));

export const porcentaje = (n) => (n === null || n === undefined ? '—' : `${Number(n).toFixed(1)} %`);

/** "2026-11-13 10:05:00" -> "13/11/2026 10:05" ; "2026-11-13" -> "13/11/2026" */
export function fecha(valor, conHora = false) {
  if (!valor) return '—';
  const [f, h] = String(valor).split(/[ T]/);
  const [a, m, d] = f.split('-');
  const base = `${d}/${m}/${a}`;
  return conHora && h ? `${base} ${h.slice(0, 5)}` : base;
}

export const hoy = () => {
  const d = new Date();
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

/** Descarga una tabla como CSV (se abre en Excel). */
export function descargarCsv(nombre, filas, columnas) {
  const escapar = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;
  const lineas = [columnas.map((c) => escapar(c.titulo)).join(';')];
  for (const f of filas) lineas.push(columnas.map((c) => escapar(f[c.campo])).join(';'));
  const blob = new Blob(['﻿' + lineas.join('\r\n')], { type: 'text/csv;charset=utf-8' });
  const enlace = document.createElement('a');
  enlace.href = URL.createObjectURL(blob);
  enlace.download = `${nombre}.csv`;
  enlace.click();
  URL.revokeObjectURL(enlace.href);
}
