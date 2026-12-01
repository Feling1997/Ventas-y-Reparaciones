<?php

declare(strict_types=1);

namespace Ventas\Estadisticas\UI\Livewire;

use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Ventas\Configuracion\Application\ConsultarStockGeneralHabilitado;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Estadisticas\Application\ConsultarEstadisticas;
use Ventas\Estadisticas\UI\GraficosEstadisticas;
use Ventas\Ventas\Application\ConsultarVentas;

/**
 * Estadísticas › Análisis comercial en Livewire (UI-016). Reemplaza a EstadisticasController, su vista, su CSS y su JavaScript.
 * Los filtros quedan en la dirección (#[Url]) como antes; al cambiarlos se vuelve a dibujar el panel sin recargar.
 * UI-020: tablero con gráficos SVG y Tailwind (evolución, dona de formas de pago, comparación, semana, horas y rankings).
 */
final class Estadisticas extends Component
{
    #[Url]
    public string $periodo = 'este_mes';

    #[Url]
    public string $desde = '';

    #[Url]
    public string $hasta = '';

    #[Url]
    public string $top = '5';

    public function limpiar(): void
    {
        $this->periodo = 'este_mes';
        $this->desde = '';
        $this->hasta = '';
        $this->top = '5';
    }

    public function render(): View
    {
        $filtros = ['periodo' => $this->periodo, 'top' => $this->top];

        if ($this->periodo === 'personalizado') {
            $filtros['desde'] = $this->desde;
            $filtros['hasta'] = $this->hasta;
        }

        $datos = [];
        $error = '';

        try {
            $contenedor = app(Container::class);
            $datos = $contenedor->get(ConsultarEstadisticas::class)->ejecutar($filtros);
            $datos['stockGeneralHabilitado'] = $contenedor->get(ConsultarStockGeneralHabilitado::class)->ejecutar();
            $datos['graficos'] = $this->graficos($datos);
            // Últimas ventas del período (10, las más recientes primero), con el caso de uso de Consultar ventas.
            $datos['recientes'] = $contenedor->get(ConsultarVentas::class)->ejecutar([
                'fecha_desde' => $datos['periodo']->desde(),
                'fecha_hasta' => $datos['periodo']->hasta(),
                'sort' => 'fecha',
                'direction' => 'desc',
            ])['items'];
        } catch (InvalidArgumentException $excepcion) {
            $error = $excepcion->getMessage();
        }

        $vista = view('estadisticas::livewire.estadisticas', ['datos' => $datos, 'error' => $error])
            ->extends('core::layouts.base', ['title' => 'Estadísticas'])
            ->section('contenido');

        return $vista;
    }

    /**
     * @param array<string, mixed> $datos
     * @return array<string, mixed>
     */
    private function graficos(array $datos): array
    {
        $graficos = new GraficosEstadisticas();
        $evolucion = $graficos->evolucion($datos['evolucion']);
        $formas = [];

        foreach ($datos['formas_pago'] as $forma) {
            $formas[] = [
                'etiqueta' => (string) $forma['forma_pago'] . ' · ' . (string) $forma['moneda_codigo'],
                'porcentaje' => (float) $forma['porcentaje'],
                'detalle' => (int) $forma['ventas'] . ' ventas · ' . (string) $forma['importe_formateado'],
            ];
        }

        $formasDona = $graficos->dona($formas);
        $resultado = [
            'actividad' => $graficos->actividad($datos['comparacion']),
            'formasEtiquetas' => $graficos->etiquetasDona($formasDona),
            'ejeProductos' => $graficos->ejeBarras(array_column($datos['productos_top'], 'cantidad')),
            'evolucion' => $evolucion,
            'tendencia' => $graficos->tendencia($evolucion['ventas']),
            'formas' => $formasDona,
            'semana' => $graficos->semana($datos['actividad_temporal']['dias']),
            'horas' => $graficos->horas($datos['actividad_temporal']['horas']),
            'productos' => $graficos->proporciones(array_column($datos['productos_top'], 'cantidad')),
            'clientes' => $graficos->proporciones(array_column($datos['clientes'], 'compras')),
            'colores' => GraficosEstadisticas::COLORES,
            'ancho' => GraficosEstadisticas::ANCHO,
            'alto' => GraficosEstadisticas::ALTO,
        ];

        return $resultado;
    }
}
