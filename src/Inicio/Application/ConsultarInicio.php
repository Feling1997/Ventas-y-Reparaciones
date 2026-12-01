<?php

declare(strict_types=1);

namespace Ventas\Inicio\Application;

use DateTimeImmutable;
use Throwable;
use UnexpectedValueException;
use Ventas\Core\Domain\Servicios\PresentacionVisual;
use Ventas\Estadisticas\Domain\Valores\PeriodoEstadisticas;
use Ventas\Inicio\Domain\Repositorios\ResumenInicioRepository;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;

final class ConsultarInicio
{
    public function __construct(private readonly ResumenInicioRepository $repository,
        private readonly AutorizarInicio $autorizar, private readonly FormateadorMoneda $monedas)
    {
    }

    /** Las rutas disponibles las aporta el adaptador HTTP; no se crean enlaces a módulos inexistentes. */
    public function ejecutar(int $usuarioId, DateTimeImmutable $ahora, array $rutas): array
    {
        $datos = ['fecha' => $ahora->format('d/m/Y'), 'zona' => $ahora->getTimezone()->getName(),
            'tarjetas' => [], 'accesos' => [], 'grafico' => null, 'actividad' => null, 'stock' => null,
            'error_acceso' => false, 'estadisticas_url' => null];
        $permisos = [];
        try {
            $permisos = $this->autorizar->ejecutar($usuarioId);
        } catch (Throwable) {
            $datos['error_acceso'] = true;
        }
        foreach (AutorizarInicio::ACCESOS as $ruta => [$titulo, $icono, , $permiso]) {
            if (($permisos[$permiso] ?? false) && isset($rutas[$ruta])) {
                $datos['accesos'][] = ['titulo' => $titulo, 'icono' => $icono, 'url' => $rutas[$ruta]];
            }
        }
        $hoy = PeriodoEstadisticas::desdeFiltros(['periodo' => 'hoy'], $ahora);
        $semana = PeriodoEstadisticas::desdeFiltros(['periodo' => 'ultimos_7_dias'], $ahora);
        // Cada cuadro lleva a su listado ya filtrado (la tarjeta solo aparece si el usuario tiene ese permiso).
        $fecha = $ahora->format('Y-m-d');
        $ventasHoy = isset($rutas['ventas.consultar']) ? $rutas['ventas.consultar'].'?fecha_desde='.$fecha.'&fecha_hasta='.$fecha : null;
        $estadisticasHoy = isset($rutas['estadisticas.index']) ? $rutas['estadisticas.index'].'?periodo=hoy' : null;
        $stockAlertas = isset($rutas['stock.index']) ? $rutas['stock.index'].'?tipo=alertas' : null;
        if ($permisos['ventas.ver'] ?? false) {
            $resumen = $this->consultar(fn (): array => $this->repository->resumen($hoy), ['ventas', 'unidades']);
            $datos['tarjetas'][] = $this->tarjeta('Ventas del día', 'bi-receipt', 'azul', $resumen,
                isset($resumen['datos']) ? [(string) $resumen['datos']['ventas']] : [], $ventasHoy);
            $datos['tarjetas'][] = $this->tarjeta('Unidades vendidas', 'bi-bag-check', 'neutro', $resumen,
                isset($resumen['datos']) ? [PresentacionVisual::decimal((string) $resumen['datos']['unidades'], 6)] : [], $ventasHoy);
            $datos['grafico'] = $this->consultar(fn (): array => $this->grafico($semana, $ahora));
            $datos['actividad'] = $this->consultar(fn (): array => $this->actividad($semana, $rutas));
            if ($permisos['estadisticas.ver'] ?? false) {
                $importes = $this->consultar(fn (): array => $this->importes($hoy));
                $datos['tarjetas'][] = $this->tarjeta('Importe vendido del día', 'bi-cash-stack', 'azul', $importes,
                    array_column($importes['datos'] ?? [], 'facturacion'), $estadisticasHoy);
                $gananciasPositivas = ($importes['datos'] ?? []) !== []
                    && !in_array(false, array_column($importes['datos'], 'ganancia_positiva'), true);
                $datos['tarjetas'][] = $this->tarjeta('Ganancia estimada del día', 'bi-graph-up-arrow', $gananciasPositivas ? 'verde' : 'neutro', $importes,
                    array_column($importes['datos'] ?? [], 'ganancia'), $estadisticasHoy);
                $datos['estadisticas_url'] = $rutas['estadisticas.index'] ?? null;
            }
        }
        if ($permisos['stock.ver'] ?? false) {
            $stock = $this->consultar(fn (): array => $this->repository->stock(), ['bajo_minimo']);
            $cantidad = isset($stock['datos']) ? (int) $stock['datos']['bajo_minimo'] : null;
            $datos['tarjetas'][] = $this->tarjeta('Stock crítico', 'bi-boxes',
                $cantidad !== null && $cantidad > 0 ? 'ambar' : 'neutro', $stock, $cantidad !== null ? [(string) $cantidad] : [], $stockAlertas);
            $datos['stock'] = ['estado' => $stock['estado'], 'cantidad' => $cantidad, 'url' => $rutas['stock.index'] ?? null];
        }

        return $datos;
    }

    private function consultar(callable $consulta, array $campos = []): array
    {
        try {
            $datos = $consulta();
            foreach ($campos as $campo) {
                if (!isset($datos[$campo]) || !is_numeric($datos[$campo])) {
                    throw new UnexpectedValueException('Indicador incompleto.');
                }
            }
            $resultado = ['estado' => 'ok', 'datos' => $datos];
        } catch (Throwable) {
            $resultado = ['estado' => 'error'];
        }

        return $resultado;
    }

    private function tarjeta(string $titulo, string $icono, string $color, array $consulta, array $valores, ?string $url = null): array
    {
        $tarjeta = ['titulo' => $titulo, 'icono' => $icono, 'color' => $color, 'estado' => $consulta['estado'], 'valores' => $valores, 'url' => $url];

        return $tarjeta;
    }

    private function importes(PeriodoEstadisticas $periodo): array
    {
        $resultado = [];
        foreach ($this->repository->importes($periodo) as $fila) {
            $contexto = ContextoMonetario::desdeDatosPersistidos($fila);
            $resultado[] = [
                'facturacion' => $contexto->codigo().' · '.$this->monedas->formatearContexto((string) $fila['facturacion'], $contexto),
                'ganancia' => $contexto->codigo().' · '.$this->monedas->formatearContexto((string) $fila['ganancia'], $contexto),
                'ganancia_positiva' => bccomp((string) $fila['ganancia'], '0', 8) === 1,
            ];
        }

        return $resultado;
    }

    private function grafico(PeriodoEstadisticas $periodo, DateTimeImmutable $ahora): array
    {
        $dias = [];
        for ($indice = 0; $indice < 7; $indice++) {
            $dias[$indice] = ['etiqueta' => $ahora->modify('-'.(6 - $indice).' days')->format('d/m'), 'ventas' => 0];
        }
        foreach ($this->repository->evolucion($periodo) as $fila) {
            $indice = (int) $fila['indice'];
            if (isset($dias[$indice])) {
                // Sólo cantidades: nunca se suman importes de monedas diferentes.
                $dias[$indice]['ventas'] += (int) $fila['ventas'];
            }
        }
        $maximo = max(array_column($dias, 'ventas'));
        foreach ($dias as &$dia) {
            $dia['altura'] = $maximo > 0 ? (int) round($dia['ventas'] * 100 / $maximo) : 0;
        }
        unset($dia);

        return ['dias' => $dias, 'total' => array_sum(array_column($dias, 'ventas'))];
    }

    private function actividad(PeriodoEstadisticas $periodo, array $rutas): array
    {
        $resultado = [];
        foreach ($this->repository->recientes($periodo) as $venta) {
            $contexto = ContextoMonetario::desdeDatosPersistidos($venta);
            $resultado[] = ['id' => (int) $venta['id'], 'fecha' => (new DateTimeImmutable($venta['fecha']))->format('d/m H:i'),
                'cliente' => (string) $venta['cliente_nombre'], 'estado' => (string) $venta['estado'],
                'total' => $contexto->codigo().' · '.$this->monedas->formatearContexto((string) $venta['total'], $contexto),
                'url' => isset($rutas['ventas.consultar']) ? $rutas['ventas.consultar'].'?ver='.(int) $venta['id'] : null];
        }

        return $resultado;
    }
}
