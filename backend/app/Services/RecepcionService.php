<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Repositories\LoteRepository;
use App\Repositories\RecepcionRepository;
use App\Support\BaseDatos\ContextoBaseDatos;
use App\Support\BaseDatos\TraductorErroresBD;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;

class RecepcionService
{
    public function __construct(
        private readonly ContextoBaseDatos $bd,
        private readonly RecepcionRepository $recepciones,
        private readonly LoteRepository $lotes,
        private readonly TraductorErroresBD $traductor,
    ) {}

    public function listar(): array
    {
        return $this->bd->ejecutar(fn () => $this->recepciones->listar());
    }

    public function detalle(int $id): array
    {
        return $this->bd->ejecutar(fn () => $this->leer($id));
    }

    /**
     * Registra la recepción en UNA transacción. Cada línea usa un lote existente
     * (id_lote) o crea uno nuevo (id_producto + numero_lote + fecha_vencimiento).
     * Los disparadores suman el stock, recalculan el costo promedio y, si hace
     * falta, suben el precio de venta: esos cambios se devuelven como avisos.
     */
    public function registrar(array $datos): array
    {
        $idEmpleado = (int) Auth::user()->id_empleado;

        return $this->bd->ejecutar(function () use ($datos, $idEmpleado) {
            $idRecepcion = $this->recepciones->crearCabecera(
                (int) $datos['id_proveedor'], $idEmpleado, $datos['fecha_recepcion'], $datos['numero_documento']
            );

            $lineas = [];
            foreach (array_values($datos['lineas']) as $i => $linea) {
                try {
                    $lineas[] = ['lote' => $this->resolverLote($linea), 'linea' => $linea, 'n' => $i + 1];
                } catch (QueryException $e) {
                    $this->fallaEnLinea($e, $i + 1);
                }
            }

            $idsProducto = array_values(array_unique(array_column(array_column($lineas, 'lote'), 'id_producto')));
            $antes = array_column($this->recepciones->precios($idsProducto), 'precio_venta', 'id_producto');

            foreach ($lineas as $l) {
                try {
                    $this->recepciones->agregarLinea($idRecepcion, $l['lote']['id_lote'],
                        (int) $l['linea']['cantidad_recibida'], (float) $l['linea']['costo_unitario']);
                } catch (QueryException $e) {
                    $this->fallaEnLinea($e, $l['n']);
                }
            }

            $avisos = [];
            foreach ($this->recepciones->precios($idsProducto) as $p) {
                $anterior = $antes[$p['id_producto']] ?? null;
                if ($anterior !== null && (float) $p['precio_venta'] !== (float) $anterior) {
                    $avisos[] = [
                        'codigo_producto' => $p['codigo_producto'],
                        'producto' => $p['nombre_producto'],
                        'precio_anterior' => $anterior,
                        'precio_nuevo' => $p['precio_venta'],
                        'mensaje' => sprintf('El precio de %s subió de S/ %.2f a S/ %.2f por el nuevo costo.',
                            $p['nombre_producto'], $anterior, $p['precio_venta']),
                    ];
                }
            }

            $recepcion = $this->leer($idRecepcion);
            $recepcion['avisos_precio'] = $avisos;

            return $recepcion;
        });
    }

    /** Solo administrador: lotes de la recepción y cuánto se puede devolver de cada uno. */
    public function devolvibles(int $id): array
    {
        return $this->bd->ejecutar(function () use ($id) {
            $this->recepciones->cabecera($id) ?? throw ApiException::noEncontrado('la recepción');

            return $this->recepciones->devolvibles($id);
        });
    }

    /** @return array{id_lote:int, id_producto:int} */
    private function resolverLote(array $linea): array
    {
        if (! empty($linea['id_lote'])) {
            $lote = $this->lotes->porId((int) $linea['id_lote']) ?? throw new ApiException(422, "El lote {$linea['id_lote']} no existe.");

            return ['id_lote' => $lote['id_lote'], 'id_producto' => $lote['id_producto']];
        }

        $idProducto = (int) $linea['id_producto'];
        $existente = $this->lotes->porProductoYNumero($idProducto, $linea['numero_lote']);
        if ($existente !== null) {
            if ($existente['fecha_vencimiento'] !== $linea['fecha_vencimiento']) {
                throw new ApiException(422, sprintf('El lote %s ya existe con vencimiento %s; revise la fecha.',
                    $linea['numero_lote'], $existente['fecha_vencimiento']));
            }

            return ['id_lote' => $existente['id_lote'], 'id_producto' => $idProducto];
        }

        $idLote = $this->lotes->crear($idProducto, $linea['numero_lote'], $linea['fecha_vencimiento']);

        return ['id_lote' => $idLote, 'id_producto' => $idProducto];
    }

    private function fallaEnLinea(QueryException $e, int $n): never
    {
        [$estado, $cuerpo] = $this->traductor->traducir($e);
        throw new ApiException($estado, $cuerpo['mensaje'], [...$cuerpo, 'linea' => $n]);
    }

    private function leer(int $id): array
    {
        $r = $this->recepciones->cabecera($id) ?? throw ApiException::noEncontrado('la recepción');
        $r['lineas'] = $this->recepciones->lineas($r['numero_documento'], $r['proveedor']);
        $r['total'] = round(array_sum(array_column($r['lineas'], 'subtotal')), 2);

        return $r;
    }
}
