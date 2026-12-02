<?php

declare(strict_types=1);

namespace Ventas\CuentasCorrientes\UI\Livewire;

use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Ventas\Core\Domain\Servicios\PresentacionVisual;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Core\UI\Livewire\ConAvisos;
use Ventas\Core\UI\Livewire\ConImpresion;
use Ventas\Core\UI\Livewire\ConPermisos;
use Ventas\Core\UI\Livewire\ConBusquedaPorLetra;
use Ventas\Core\UI\Livewire\ConPorPagina;
use Ventas\CuentasCorrientes\Application\BuscarReciboCuentaCorriente;
use Ventas\CuentasCorrientes\Application\ListarCuentasVencidas;
use Ventas\CuentasCorrientes\Application\ListarCuotasPendientesDetalle;
use Ventas\CuentasCorrientes\Application\MarcarAlertasLeidas;
use Ventas\CuentasCorrientes\Application\MarcarCuentaVencidaLeida;
use Ventas\CuentasCorrientes\Application\ObtenerResumenGeneralCuentaCorriente;
use Ventas\CuentasCorrientes\Application\RegistrarPagoCuentaCorriente;
use Ventas\CuentasCorrientes\UI\ConFormatoMonetario;

/**
 * Cuentas corrientes en Livewire (UI-019). Reemplaza a CuentasCorrientesController::index, su vista, su CSS y su JavaScript.
 * Cuotas pendientes paginadas (5 a 25 filas, 10 de entrada) con búsqueda y orden; cobro en modal (cuentascorrientes.pagos) con enlace al recibo;
 * cuentas vencidas en modal con «Marcar como leída» y «Marcar todas».
 */
final class CuentasCorrientes extends Component
{
    use ConAvisos;
    use ConImpresion;
    use ConFormatoMonetario;
    use ConPermisos;
    use WithPagination;
    use ConPorPagina;
    use ConBusquedaPorLetra;


    private const COLUMNAS = ['cliente', 'concepto', 'vencimiento', 'monto', 'pendiente', 'estado'];

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: 'vencimiento')]
    public string $sort = 'vencimiento';

    #[Url(except: 'asc')]
    public string $direction = 'asc';

    public bool $vencidasAbiertas = false;

    /** @var array<string, mixed>|null datos de la cuota que se está cobrando (solo para mostrar) */
    #[Locked]
    public ?array $cobro = null;

    public string $importe = '';

    public string $formaPago = 'EFECTIVO';

    public string $tipoTarjeta = 'DEBITO';

    public string $cuotasTarjeta = '1';

    public string $observacion = '';

    #[Locked]
    public int $reciboId = 0;

    /** Desde la campana de alertas (?vencidas=1) se entra con la lista de cuentas vencidas abierta. */
    public function mount(): void
    {
        if (request()->query('vencidas') !== null) {
            $this->abrirVencidas();
        }
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function ordenar(string $columna): void
    {
        if (in_array($columna, self::COLUMNAS, true)) {
            $this->direction = $this->sort === $columna && $this->direction === 'asc' ? 'desc' : 'asc';
            $this->sort = $columna;
            $this->resetPage();
        }
    }

    public function limpiar(): void
    {
        $this->q = '';
        $this->resetPage();
    }

    public function cobrar(int $idCuota): void
    {
        if ($this->exigirPermiso('cuentascorrientes.pagos')) {
            $cuota = null;

            foreach ($this->cuotas() as $fila) {
                $cuota = (int) ($fila['id'] ?? 0) === $idCuota ? $fila : $cuota;
            }

            if ($cuota !== null && bccomp((string) ($cuota['pendiente'] ?? '0'), '0', 30) === 1) {
                $this->cobro = [
                    'id_cuota' => (int) $cuota['id'],
                    'id_cuenta' => (int) ($cuota['id_cuenta'] ?? 0),
                    'cliente' => (string) ($cuota['cliente_nombre'] ?? ''),
                    'id_venta' => (int) ($cuota['id_venta'] ?? 0),
                    'vencimiento' => (string) ($cuota['vencimiento'] ?? ''),
                    'moneda' => (string) ($cuota['moneda_codigo'] ?? ''),
                    'total' => (string) ($cuota['monto_formateado'] ?? ''),
                    'pendiente' => (string) ($cuota['pendiente_formateado'] ?? ''),
                ];
                $this->importe = PresentacionVisual::decimalEntrada((string) ($cuota['pendiente'] ?? '0'));
                $this->formaPago = 'EFECTIVO';
                $this->tipoTarjeta = 'DEBITO';
                $this->cuotasTarjeta = '1';
                $this->observacion = '';
                $this->reciboId = 0;
            }
        }
    }

    public function cerrarCobro(): void
    {
        $this->cobro = null;
        $this->reciboId = 0;
    }

    public function registrarPago(): void
    {
        $this->validate([
            'importe' => 'required|numeric|gt:0',
            'formaPago' => 'required|in:EFECTIVO,TARJETA,TRANSFERENCIA,QR',
            'tipoTarjeta' => 'required|in:DEBITO,CREDITO',
            'cuotasTarjeta' => 'required|integer|min:1',
            'observacion' => 'nullable|string|max:500',
        ]);

        if ($this->cobro !== null && $this->reciboId === 0 && $this->exigirPermiso('cuentascorrientes.pagos')) {
            $cobro = $this->cobro;
            $esTarjeta = $this->formaPago === 'TARJETA';
            $datos = [
                'importe' => trim($this->importe),
                'observacion' => trim($this->observacion),
                'forma' => $this->formaPago,
                'tipo' => $esTarjeta ? $this->tipoTarjeta : null,
                'cuotas' => $esTarjeta && $this->tipoTarjeta === 'CREDITO' ? (int) $this->cuotasTarjeta : null,
            ];
            $resultado = [];
            $mensaje = 'Pago registrado correctamente.';
            $contenedor = app(Container::class);
            $registrado = $this->ejecutarConAviso(function () use ($contenedor, $cobro, $datos, &$resultado, &$mensaje): void {
                $resultado = $contenedor->get(RegistrarPagoCuentaCorriente::class)->ejecutar(
                    $cobro['id_cuenta'], $cobro['id_cuota'], $datos['importe'], $datos['observacion'], $this->usuarioId(),
                    $datos['forma'], $datos['tipo'], $datos['cuotas']
                );

                if (($resultado['ok'] ?? false) !== true) {
                    throw new DomainException((string) ($resultado['error'] ?? '') !== '' ? (string) $resultado['error'] : 'No se pudo registrar.');
                }

                $mensaje = $this->mensajePago($contenedor, $resultado);
            }, 'Pago registrado correctamente.', campoError: ['importe' => 'importe', 'monto' => 'importe', '*' => 'general']);

            if ($registrado && $mensaje !== 'Pago registrado correctamente.') {
                // Si el pago generó saldo a favor, el aviso lo informa (mismo texto que antes).
                $this->dispatch('aviso', tipo: 'exito', mensaje: $mensaje);
            }

            if ($registrado) {
                $this->reciboId = (int) ($resultado['id_recibo'] ?? 0);
            }
        }
    }

    public function abrirVencidas(): void
    {
        $this->vencidasAbiertas = true;
    }

    public function cerrarVencidas(): void
    {
        $this->vencidasAbiertas = false;
    }

    public function marcarLeida(int $idCuota): void
    {
        $usuarioId = $this->usuarioId();
        $this->ejecutarConAviso(function () use ($idCuota, $usuarioId): void {
            if (! app(Container::class)->get(MarcarCuentaVencidaLeida::class)->ejecutar($idCuota, $usuarioId)) {
                throw new DomainException('No se pudo actualizar la cuenta vencida.');
            }
        }, 'Cuenta vencida marcada como leída.');
    }

    public function marcarTodasLeidas(): void
    {
        $usuarioId = $this->usuarioId();
        $this->ejecutarConAviso(function () use ($usuarioId): void {
            app(Container::class)->get(MarcarAlertasLeidas::class)->ejecutar($usuarioId);
        }, 'Cuentas vencidas marcadas como leídas.');
    }

    /** Recibo: diálogo de impresión de Chrome en la misma ventana (UI-032). */
    public function imprimirRecibo(int $id): void
    {
        if ($id > 0) {
            $this->mandarAImprimir(route('cuentas-corrientes.recibo', ['id' => $id]));
        }
    }

    public function render(): View
    {
        $contenedor = app(Container::class);
        $cuotas = $this->cuotas();
        $this->aplicarLetra($cuotas, static fn (array $cuota): string => (string) ($cuota['cliente_nombre'] ?? ''));
        $total = count($cuotas);
        $paginas = max(1, (int) ceil($total / $this->porPaginaValido()));
        $pagina = min(max(1, (int) $this->getPage()), $paginas);
        $vencidas = $this->vencidasAbiertas
            ? $this->formatearColeccionMonetaria($contenedor->get(ListarCuentasVencidas::class)->ejecutar($this->usuarioId()), $contenedor, ['importe'])
            : [];

        $vista = view('cuentas-corrientes::livewire.cuentas-corrientes', [
            'cuotas' => array_slice($cuotas, ($pagina - 1) * $this->porPaginaValido(), $this->porPaginaValido()),
            'total' => $total,
            'pagina' => $pagina,
            'paginas' => $paginas,
            'resumen' => $this->resumen($contenedor),
            'vencidas' => $vencidas,
            'puedeCobrar' => $this->permitido('cuentascorrientes.pagos'),
        ])->extends('core::layouts.base', ['title' => 'Cuentas corrientes'])->section('contenido');

        return $vista;
    }

    /** @return array<int, array<string, mixed>> */
    private function cuotas(): array
    {
        $contenedor = app(Container::class);
        $sort = in_array($this->sort, self::COLUMNAS, true) ? $this->sort : 'vencimiento';
        $direction = $this->direction === 'desc' ? 'desc' : 'asc';
        $cuotas = $this->formatearColeccionMonetaria(
            $contenedor->get(ListarCuotasPendientesDetalle::class)->ejecutar(trim($this->q), 'todos', $sort, $direction),
            $contenedor,
            ['monto', 'pendiente']
        );

        return $cuotas;
    }

    /** @return array<string, mixed> */
    private function resumen(Container $contenedor): array
    {
        $resumen = $contenedor->get(ObtenerResumenGeneralCuentaCorriente::class)->ejecutar();
        $resumen['saldos_formateados'] = [];

        foreach ((array) ($resumen['saldos'] ?? []) as $saldo) {
            $formateado = $this->formatearRegistroMonetario((array) $saldo, $contenedor, ['saldo']);
            $resumen['saldos_formateados'][] = (string) ($formateado['saldo_formateado'] ?? '');
        }

        return $resumen;
    }

    /** @param array<string, mixed> $resultado */
    private function mensajePago(Container $contenedor, array $resultado): string
    {
        $mensaje = 'Pago registrado correctamente.';

        if (bccomp((string) ($resultado['saldo_favor'] ?? '0'), '0', 30) === 1) {
            $recibo = $contenedor->get(BuscarReciboCuentaCorriente::class)->ejecutar((int) ($resultado['id_recibo'] ?? 0));
            $formateado = is_array($recibo) ? $this->formatearRegistroMonetario($recibo, $contenedor, ['saldo_favor_generado']) : [];
            $mensaje = 'Pago registrado. Saldo a favor generado: ' . ($formateado['saldo_favor_generado_formateado'] ?? (string) $resultado['saldo_favor']) . '.';
        }

        return $mensaje;
    }

    private function usuarioId(): int
    {
        $usuario = session('usuario_logueado', []);
        $usuarioId = is_array($usuario) ? max(0, (int) ($usuario['id'] ?? 0)) : 0;

        return $usuarioId;
    }
}
