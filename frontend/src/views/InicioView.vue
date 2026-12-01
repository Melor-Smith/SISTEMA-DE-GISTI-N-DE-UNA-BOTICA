<template>
  <div class="pagina">
    <div class="pagina-titulo">
      <div>
        <h1>Resumen general de tu botica</h1>
        <p>Supervisa tu inventario, ventas y ganancias en un solo lugar.</p>
      </div>
      <span class="fecha-hoy">{{ fechaHoy }} · {{ esAdministrador ? 'Vista general' : 'Mostrador' }}</span>
    </div>

    <p v-if="cargando" class="cargando">Cargando resumen…</p>

    <template v-else-if="datos">
      <div v-if="esAdministrador" class="rejilla rejilla-4">
        <Kpi etiqueta="Inventario (Costo)" icono="productos" :valor="soles(datos.inventario?.inventario_costo)" detalle="Valorización al costo" />
        <Kpi etiqueta="Inventario (Venta)" icono="billetera" :valor="soles(datos.inventario?.inventario_venta)" detalle="Valor de venta disponible" />
        <Kpi etiqueta="Ventas Totales" icono="tendencia" :valor="soles(datos.ganancia_anio?.ingresos ?? 0)" :detalle="`Acumulado · ${anio}`"
             :tendencia="tendenciaMensual(datos.ganancia_por_mes, 'ingresos')" />
        <Kpi etiqueta="Ganancia Real" icono="objetivo" :valor="soles(datos.ganancia_anio?.ganancia ?? 0)" destacado
             :detalle="`${porcentaje(datos.ganancia_anio?.margen_pct ?? 0)} de margen real`"
             :tendencia="tendenciaMensual(datos.ganancia_por_mes, 'ganancia')" />
      </div>
      <div v-if="esAdministrador" class="separador"></div>

      <div class="rejilla rejilla-2">
        <Tarjeta titulo="Alertas de Stock" subtitulo="Productos agotados o bajo su stock mínimo">
          <template #acciones><Insignia :texto="`${datos.alertas_stock.length} productos`" tipo="alerta" /></template>
          <p v-if="!datos.alertas_stock.length" class="vacio">Todo el stock está sobre su mínimo.</p>
          <ul class="lista">
            <li v-for="a in datos.alertas_stock" :key="a.codigo_producto">
              <span class="codigo-gris">{{ a.codigo_producto }}</span>
              <div class="crece"><strong>{{ a.producto }}</strong><small>Stock: {{ a.stock_vendible }} · Mín.: {{ a.stock_minimo }}</small></div>
              <Insignia :texto="a.estado" />
            </li>
          </ul>
        </Tarjeta>

        <Tarjeta titulo="Lotes por Vencer" subtitulo="Próximos 90 días">
          <p v-if="!datos.lotes_por_vencer.length" class="vacio">No hay lotes por vencer.</p>
          <ul class="lista">
            <li v-for="l in datos.lotes_por_vencer" :key="l.codigo_lote">
              <div class="crece"><span class="codigo">{{ l.codigo_lote }}</span><strong>{{ l.producto }}</strong></div>
              <small class="texto-gris">Vence: {{ fecha(l.fecha_vencimiento) }}<br />
                <span :class="l.dias_restantes < 0 ? 'texto-error' : 'texto-alerta'">
                  {{ l.dias_restantes < 0 ? 'Vencido' : `${l.dias_restantes} días` }}
                </span>
              </small>
              <Insignia :texto="`${l.stock_actual} und`" :tipo="l.dias_restantes < 0 ? 'error' : 'alerta'" />
            </li>
          </ul>
        </Tarjeta>

        <Tarjeta v-if="esAdministrador" class="ancho-completo" :titulo="`Ingresos y Ganancias por Mes (${anio})`" subtitulo="Importes expresados en soles">
          <GraficoBarras :grupos="grupos" :series="SERIES" titulo="Ingresos y ganancias por mes" />
        </Tarjeta>

        <Tarjeta class="ancho-completo" titulo="Promociones vigentes" subtitulo="Se aplican solas al registrar la venta">
          <p v-if="!datos.promociones_vigentes.length" class="vacio">No hay promociones vigentes hoy.</p>
          <ul class="lista">
            <li v-for="(p, i) in datos.promociones_vigentes" :key="i">
              <Insignia texto="VIGENTE" />
              <div class="crece"><strong>{{ p.nombre }}</strong><small>{{ p.aplica_a }}</small></div>
              <span class="texto-ok">{{ p.tipo_descuento === 'PORCENTAJE' ? `${p.valor} %` : soles(p.valor) }}</span>
              <small class="texto-gris">hasta {{ fecha(p.fecha_fin) }}</small>
            </li>
          </ul>
        </Tarjeta>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { inicioApi } from '@/api';
import { useSesion } from '@/stores/sesion';
import { useNotificaciones } from '@/stores/notificaciones';
import { soles, porcentaje, fecha, MESES, MESES_LARGOS, tendenciaMensual } from '@/utils/formato';
import Tarjeta from '@/components/ui/Tarjeta.vue';
import Insignia from '@/components/ui/Insignia.vue';
import Kpi from '@/components/ui/Kpi.vue';
import GraficoBarras from '@/components/ui/GraficoBarras.vue';

const { esAdministrador } = useSesion();
const avisos = useNotificaciones();
const datos = ref(null);
const cargando = ref(true);
const anio = new Date().getFullYear();
const fechaHoy = new Date().toLocaleDateString('es-PE', { day: 'numeric', month: 'short', year: 'numeric' });

const SERIES = [
  { campo: 'ingresos', nombre: 'Ingresos' },
  { campo: 'ganancia', nombre: 'Ganancias' },
];
const capitalizar = (t) => t[0].toUpperCase() + t.slice(1);
const grupos = computed(() =>
  (datos.value?.ganancia_por_mes ?? []).map((m) => ({
    etiqueta: MESES[m.mes - 1], titulo: `${capitalizar(MESES_LARGOS[m.mes - 1])} ${anio} · ${m.estado}`, datos: m,
  })),
);

onMounted(async () => {
  try {
    datos.value = await inicioApi.resumen();
  } catch (e) {
    avisos.error(e);
  } finally {
    cargando.value = false;
  }
});
</script>

<style scoped>
.fecha-hoy { background: var(--superficie); border: 1px solid var(--linea); border-radius: 8px; padding: 9px 14px; font-size: 12.5px; color: var(--gris); white-space: nowrap; }
.lista { list-style: none; margin: 0; padding: 0; }
.lista li { display: flex; align-items: center; gap: 16px; padding: 12px 0; border-bottom: 1px solid var(--linea); }
.lista li:last-child { border-bottom: 0; }
.lista .crece { flex: 1; display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.lista strong { font-weight: 500; color: var(--titulo); font-size: 14px; }
.lista small { color: var(--gris); font-size: 12px; }
.codigo-gris { color: var(--gris); font-size: 12.5px; width: 60px; }
.codigo { font-size: 12.5px; color: var(--primario); font-weight: 600; }
.vacio { color: var(--gris); font-size: 13px; margin: 0; }
</style>
