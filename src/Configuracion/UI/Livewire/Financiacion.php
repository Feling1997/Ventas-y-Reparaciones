<?php

declare(strict_types=1);

namespace Ventas\Configuracion\UI\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;
use RuntimeException;
use Ventas\Configuracion\Application\GuardarConfiguracion;
use Ventas\Configuracion\Application\ObtenerConfiguracionGeneral;
use Ventas\Configuracion\Application\ValidarCambioStockGeneral;
use Ventas\Core\Domain\Servicios\PresentacionVisual;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Core\UI\Livewire\ConAvisos;

/**
 * Configuración › Financiación de ventas en Livewire (UI-009). Reemplaza a ConfiguracionController::index/guardar.
 * Mismas validaciones; si no se puede desactivar Stock general, el interruptor vuelve a su valor guardado.
 */
final class Financiacion extends Component
{
    use ConAvisos;

    private const AVISOS_DIAS = [0, 1, 3, 7, 15, 30];

    public bool $stockGeneral = true;

    public bool $stockGeneralGuardado = true;

    public string $interes = '0';

    public string $tipoInteres = 'TOTAL';

    public string $cuotas = '12';

    public string $avisoDias = '3';

    public function mount(): void
    {
        $configuracion = app(Container::class)->get(ObtenerConfiguracionGeneral::class)->ejecutar();
        $this->stockGeneral = (string) ($configuracion['stock_general_habilitado'] ?? '1') === '1';
        $this->stockGeneralGuardado = $this->stockGeneral;
        $this->interes = PresentacionVisual::decimalEntrada((string) ($configuracion['ventas_interes_predeterminado'] ?? '0'));
        $this->tipoInteres = (string) ($configuracion['ventas_tipo_interes_predeterminado'] ?? 'TOTAL');
        $this->cuotas = (string) ($configuracion['ventas_cuotas_maximas'] ?? '12');
        $this->avisoDias = (string) (int) ($configuracion['ventas_aviso_vencimiento_dias'] ?? 3);
    }

    public function guardar(): void
    {
        $datos = [
            'stock_general_habilitado' => $this->stockGeneral ? '1' : '0',
            'ventas_interes_predeterminado' => trim($this->interes),
            'ventas_tipo_interes_predeterminado' => $this->tipoInteres,
            'ventas_cuotas_maximas' => trim($this->cuotas),
            'ventas_aviso_vencimiento_dias' => $this->avisoDias,
        ];
        $guardado = false;

        if ($this->datosValidos($datos)) {
            $guardado = $this->ejecutarConAviso(function () use ($datos): void {
                $contenedor = app(Container::class);
                $contenedor->get(ValidarCambioStockGeneral::class)->ejecutar($datos['stock_general_habilitado'] === '1');

                if (! $contenedor->get(GuardarConfiguracion::class)->ejecutar($datos)) {
                    throw new RuntimeException('No se pudo guardar la configuracion comercial.');
                }
            }, 'Configuracion comercial guardada.', [RuntimeException::class], campoError: 'general');
        }

        if ($guardado) {
            $this->stockGeneralGuardado = $this->stockGeneral;
        } else {
            $this->stockGeneral = $this->stockGeneralGuardado;
        }
    }

    public function render(): View
    {
        $vista = view('configuracion::livewire.financiacion', ['avisosDias' => self::AVISOS_DIAS])
            ->extends('core::layouts.base', ['title' => 'Configuración'])
            ->section('contenido');

        return $vista;
    }

    /**
     * Marca en rojo, debajo de cada campo, lo que no es válido (sin aviso flotante).
     *
     * @param array<string, string> $datos
     */
    private function datosValidos(array $datos): bool
    {
        $this->resetErrorBag();
        $errores = array_filter([
            'interes' => is_numeric($datos['ventas_interes_predeterminado']) && (float) $datos['ventas_interes_predeterminado'] >= 0 ? '' : 'Ingresá un interés de 0 o más.',
            'tipoInteres' => in_array($datos['ventas_tipo_interes_predeterminado'], ['MENSUAL', 'TOTAL'], true) ? '' : 'Elegí el tipo de interés.',
            'cuotas' => (int) $datos['ventas_cuotas_maximas'] > 0 ? '' : 'Ingresá 1 cuota o más.',
            'avisoDias' => in_array((int) $datos['ventas_aviso_vencimiento_dias'], self::AVISOS_DIAS, true) ? '' : 'Elegí cuándo avisar.',
        ]);

        foreach ($errores as $campo => $mensaje) {
            $this->addError($campo, $mensaje);
        }

        return $errores === [];
    }
}
