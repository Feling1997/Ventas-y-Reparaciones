<?php

declare(strict_types=1);

namespace Ventas\Estadisticas\Application;

use Ventas\Estadisticas\Domain\Repositorios\EstadisticasRepository;
use Ventas\Estadisticas\Domain\Valores\PeriodoEstadisticas;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;

final class ConsultarEstadisticas
{
    public function __construct(
        private readonly EstadisticasRepository $repository,
        private readonly FormateadorMoneda $formateadorMoneda
    ) {
    }

    public function ejecutar(array $filtros): array
    {
        $periodo = PeriodoEstadisticas::desdeFiltros($filtros);
        $anterior = $periodo->anterior();
        $limite = $this->limiteRanking((int) ($filtros['top'] ?? 5));
        $resumen = $this->repository->resumenVentas($periodo);
        $resumenAnterior = $this->repository->resumenVentas($anterior);
        $importes = $this->repository->importesVentas($periodo);
        $importesAnteriores = $this->repository->importesVentas($anterior);
        $resultado = [
            'periodo' => $periodo,
            'periodo_anterior' => $anterior,
            'top' => $limite,
            'resumen' => $this->prepararResumen($resumen, $resumenAnterior, $importes, $importesAnteriores),
            'evolucion' => $this->prepararEvolucion($this->repository->evolucionVentas($periodo)),
            'comparacion' => $this->prepararComparacion(
                $this->repository->evolucionVentas($periodo),
                $this->repository->evolucionVentas($anterior)
            ),
            'formas_pago' => $this->prepararFormasPago($this->repository->ventasPorFormaPago($periodo)),
            'productos_top' => $this->prepararRankingProductos(
                $this->repository->productosMasVendidos($periodo, $limite),
                (string) ($resumen['unidades'] ?? '0')
            ),
            'productos_menor_movimiento' => $this->repository->productosMenorMovimiento($periodo, $limite),
            'clientes' => $this->prepararClientes(
                $this->repository->clientesMayorActividad($periodo, $limite)
            ),
            'actividad_temporal' => $this->repository->actividadTemporal($periodo),
            'stock' => $this->repository->situacionStock(),
            'stock_critico' => $this->repository->stockCritico(10),
            'cuentas_corrientes' => $this->prepararCuentasCorrientes(
                $this->repository->situacionCuentasCorrientes()
            ),
        ];

        return $resultado;
    }

    private function prepararResumen(array $actual, array $anterior, array $importes, array $importesAnteriores): array
    {
        $ventasActual = (string) ($actual['ventas'] ?? '0');
        $ventasAnterior = (string) ($anterior['ventas'] ?? '0');
        $porCodigoActual = $this->indexarPorCodigo($importes);
        $porCodigoAnterior = $this->indexarPorCodigo($importesAnteriores);
        $codigos = array_values(array_unique(array_merge(array_keys($porCodigoActual), array_keys($porCodigoAnterior))));
        sort($codigos);
        $monedas = [];

        foreach ($codigos as $codigo) {
            $importe = $porCodigoActual[$codigo] ?? $porCodigoAnterior[$codigo];
            $comparable = $porCodigoAnterior[$codigo] ?? [];
            $actualMoneda = $porCodigoActual[$codigo] ?? [];
            $ventasMoneda = (string) ($actualMoneda['ventas'] ?? '0');
            $facturacion = (string) ($actualMoneda['facturacion'] ?? '0');
            $ganancia = (string) ($actualMoneda['ganancia'] ?? '0');
            $ticketPromedio = bccomp($ventasMoneda, '0', 6) === 1
                ? bcdiv($facturacion, $ventasMoneda, 8)
                : '0';
            $ticketAnterior = bccomp((string) ($comparable['ventas'] ?? '0'), '0', 6) === 1
                ? bcdiv(
                    (string) ($comparable['facturacion'] ?? '0'),
                    (string) $comparable['ventas'],
                    8
                )
                : '0';
            $monedas[] = [
                'codigo' => $codigo,
                'facturacion' => $this->formatearImporte($facturacion, $importe),
                'ganancia' => $this->formatearImporte($ganancia, $importe),
                'ticket_promedio' => $this->formatearImporte($ticketPromedio, $importe),
                'comparacion_facturacion' => $this->comparacion(
                    $facturacion,
                    (string) ($comparable['facturacion'] ?? '0')
                ),
                'comparacion_ticket' => $this->comparacion($ticketPromedio, $ticketAnterior),
            ];
        }

        return [
            'ventas' => (int) $ventasActual,
            'unidades' => (string) ($actual['unidades'] ?? '0'),
            'clientes' => (int) ($actual['clientes'] ?? 0),
            'comparacion_ventas' => $this->comparacion($ventasActual, $ventasAnterior),
            'monedas' => $monedas,
            'ganancia_disponible' => true,
        ];
    }

    private function prepararEvolucion(array $filas): array
    {
        $maximoVentas = 0;
        $maximosImportes = [];

        foreach ($filas as $fila) {
            $maximoVentas = max($maximoVentas, (int) ($fila['ventas'] ?? 0));
            $codigo = (string) ($fila['moneda_codigo'] ?? '');
            $maximosImportes[$codigo] = $this->maximoDecimal(
                (string) ($maximosImportes[$codigo] ?? '0'),
                (string) ($fila['facturacion'] ?? '0')
            );
        }

        foreach ($filas as &$fila) {
            $codigo = (string) ($fila['moneda_codigo'] ?? '');
            $fila['altura_ventas'] = $this->porcentajeEntero((string) ($fila['ventas'] ?? '0'), (string) $maximoVentas);
            $fila['altura_facturacion'] = $this->porcentajeEntero(
                (string) ($fila['facturacion'] ?? '0'),
                (string) ($maximosImportes[$codigo] ?? '0')
            );
            $fila['facturacion_formateada'] = $this->formatearImporte(
                (string) ($fila['facturacion'] ?? '0'),
                $fila
            );
        }
        unset($fila);

        return $filas;
    }

    private function prepararComparacion(array $actual, array $anterior): array
    {
        $actualAgrupado = $this->ventasPorIndice($actual);
        $anteriorAgrupado = $this->ventasPorIndice($anterior);
        $indices = array_values(array_unique(array_merge(array_keys($actualAgrupado), array_keys($anteriorAgrupado))));
        sort($indices);
        $maximo = 0;
        $resultado = [];

        foreach ($indices as $indice) {
            $ventasActual = (int) ($actualAgrupado[$indice]['ventas'] ?? 0);
            $ventasAnterior = (int) ($anteriorAgrupado[$indice]['ventas'] ?? 0);
            $maximo = max($maximo, $ventasActual, $ventasAnterior);
            $resultado[] = [
                'etiqueta' => (string) ($actualAgrupado[$indice]['etiqueta'] ?? $anteriorAgrupado[$indice]['etiqueta'] ?? ''),
                'actual' => $ventasActual,
                'anterior' => $ventasAnterior,
            ];
        }

        foreach ($resultado as &$fila) {
            $fila['altura_actual'] = $this->porcentajeEntero((string) $fila['actual'], (string) $maximo);
            $fila['altura_anterior'] = $this->porcentajeEntero((string) $fila['anterior'], (string) $maximo);
        }
        unset($fila);

        return $resultado;
    }

    private function prepararFormasPago(array $filas): array
    {
        $total = array_sum(array_map(static fn (array $fila): int => (int) ($fila['ventas'] ?? 0), $filas));

        foreach ($filas as &$fila) {
            $fila['porcentaje'] = $total > 0 ? round(((int) $fila['ventas'] * 100) / $total, 1) : 0;
            $fila['importe_formateado'] = $this->formatearImporte(
                (string) ($fila['importe'] ?? '0'),
                $fila
            );
        }
        unset($fila);

        return $filas;
    }

    private function prepararRankingProductos(array $filas, string $unidadesTotales): array
    {
        foreach ($filas as &$fila) {
            $fila['participacion'] = $this->porcentajeDecimal(
                (string) ($fila['cantidad'] ?? '0'),
                $unidadesTotales
            );
            $fila['facturacion_formateada'] = $this->formatearImporte(
                (string) ($fila['facturacion'] ?? '0'),
                $fila
            );
        }
        unset($fila);

        return $filas;
    }

    private function prepararClientes(array $filas): array
    {
        foreach ($filas as &$fila) {
            $fila['total_formateado'] = $this->formatearImporte((string) ($fila['total'] ?? '0'), $fila);
        }
        unset($fila);

        return $filas;
    }

    private function prepararCuentasCorrientes(array $datos): array
    {
        foreach ($datos['totales'] as &$total) {
            $total['saldo_formateado'] = $this->formatearImporte((string) ($total['saldo'] ?? '0'), $total);
        }
        unset($total);

        return $datos;
    }

    private function formatearImporte(string $importe, array $datos): string
    {
        $contexto = ContextoMonetario::desdeDatosPersistidos($datos);
        $resultado = $this->formateadorMoneda->formatearContexto($importe, $contexto);

        return $resultado;
    }

    private function comparacion(string $actual, string $anterior): array
    {
        $porcentaje = null;
        $direccion = 'igual';

        if (bccomp($anterior, '0', 8) !== 0) {
            $diferencia = bcsub($actual, $anterior, 8);
            $porcentaje = (float) bcmul(bcdiv($diferencia, $anterior, 8), '100', 4);
            $direccion = $porcentaje > 0 ? 'sube' : ($porcentaje < 0 ? 'baja' : 'igual');
        } elseif (bccomp($actual, '0', 8) === 1) {
            $direccion = 'sube';
        }

        return ['direccion' => $direccion, 'porcentaje' => $porcentaje];
    }

    private function indexarPorCodigo(array $filas): array
    {
        $resultado = [];

        foreach ($filas as $fila) {
            $resultado[(string) ($fila['moneda_codigo'] ?? '')] = $fila;
        }

        return $resultado;
    }

    private function ventasPorIndice(array $filas): array
    {
        $resultado = [];

        foreach ($filas as $fila) {
            $indice = (int) ($fila['indice'] ?? 0);

            if (! isset($resultado[$indice])) {
                $resultado[$indice] = ['ventas' => 0, 'etiqueta' => (string) ($fila['etiqueta'] ?? '')];
            }

            $resultado[$indice]['ventas'] += (int) ($fila['ventas'] ?? 0);
        }

        return $resultado;
    }

    private function porcentajeEntero(string $valor, string $total): int
    {
        $resultado = 0;

        if (bccomp($total, '0', 8) === 1) {
            $resultado = max(2, min(100, (int) round((float) bcmul(bcdiv($valor, $total, 8), '100', 2))));
        }

        return $resultado;
    }

    private function porcentajeDecimal(string $valor, string $total): string
    {
        $resultado = '0';

        if (bccomp($total, '0', 8) === 1) {
            $resultado = bcadd(bcmul(bcdiv($valor, $total, 8), '100', 4), '0.05', 1);
        }

        return $resultado;
    }

    private function maximoDecimal(string $primero, string $segundo): string
    {
        $resultado = bccomp($primero, $segundo, 8) >= 0 ? $primero : $segundo;

        return $resultado;
    }

    private function limiteRanking(int $limite): int
    {
        $resultado = in_array($limite, [5, 10, 20], true) ? $limite : 5;

        return $resultado;
    }
}
