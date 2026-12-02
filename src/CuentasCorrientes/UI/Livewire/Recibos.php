<?php

declare(strict_types=1);

namespace Ventas\CuentasCorrientes\UI\Livewire;

use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Core\UI\Livewire\ConAvisos;
use Ventas\Core\UI\Livewire\ConImpresion;
use Ventas\Core\UI\Livewire\ConPermisos;
use Ventas\Core\UI\Livewire\ConBusquedaPorLetra;
use Ventas\Core\UI\Livewire\ConPorPagina;
use Ventas\CuentasCorrientes\Application\AnularReciboCuentaCorriente;
use Ventas\CuentasCorrientes\Application\ListarRecibosCuentaCorriente;
use Ventas\CuentasCorrientes\UI\ConFormatoMonetario;

/**
 * Cuentas corrientes › Recibos en Livewire (UI-019). Reemplaza a CuentasCorrientesController::recibos y anularRecibo, su vista y su JavaScript.
 * Paginado (5 a 25 filas, 10 de entrada) con filtros y orden; «Ver» abre el recibo en otra pestaña; anular pide motivo (cuentascorrientes.pagos).
 */
final class Recibos extends Component
{
    use ConAvisos;
    use ConImpresion;
    use ConFormatoMonetario;
    use ConPermisos;
    use WithPagination;
    use ConPorPagina;
    use ConBusquedaPorLetra;


    private const COLUMNAS = ['numero', 'fecha', 'cliente', 'venta', 'importe', 'moneda', 'forma_pago', 'estado'];

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $estado = '';

    #[Url(except: '')]
    public string $desde = '';

    #[Url(except: '')]
    public string $hasta = '';

    #[Url(except: '')]
    public string $moneda = '';

    #[Url(except: 'fecha')]
    public string $sort = 'fecha';

    #[Url(except: 'desc')]
    public string $direction = 'desc';

    #[Locked]
    public ?int $anulandoId = null;

    #[Locked]
    public int $anulandoVenta = 0;

    public string $motivo = '';

    public function updated(string $propiedad): void
    {
        if (in_array($propiedad, ['q', 'estado', 'desde', 'hasta', 'moneda'], true)) {
            $this->resetPage();
        }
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
        $this->estado = '';
        $this->desde = '';
        $this->hasta = '';
        $this->moneda = '';
        $this->resetPage();
    }

    public function pedirAnular(int $id, int $idVenta): void
    {
        if ($this->exigirPermiso('cuentascorrientes.pagos')) {
            $this->anulandoId = $id;
            $this->anulandoVenta = $idVenta;
            $this->motivo = '';
        }
    }

    public function cancelarAnular(): void
    {
        $this->anulandoId = null;
    }

    public function anular(): void
    {
        $this->validate(['motivo' => 'required|string|max:500']);
        $id = (int) $this->anulandoId;

        if ($id > 0 && $this->exigirPermiso('cuentascorrientes.pagos')) {
            $motivo = $this->motivo;
            $usuarioId = $this->usuarioId();
            $anulado = $this->ejecutarConAviso(function () use ($id, $motivo, $usuarioId): void {
                $resultado = app(Container::class)->get(AnularReciboCuentaCorriente::class)->ejecutar($id, $motivo, $usuarioId);

                if (($resultado['ok'] ?? false) !== true) {
                    throw new DomainException((string) (($resultado['error'] ?? '') ?: 'No fue posible anular el recibo.'));
                }
            }, 'Recibo anulado correctamente.', campoError: ['motivo' => 'motivo', '*' => 'general']);

            if ($anulado) {
                $this->anulandoId = null;
            }
        }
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
        $listar = $contenedor->get(ListarRecibosCuentaCorriente::class);
        $filtros = [
            'q' => trim($this->q),
            'estado' => strtoupper(trim($this->estado)),
            'desde' => trim($this->desde),
            'hasta' => trim($this->hasta),
            'moneda' => strtoupper(trim($this->moneda)),
        ];
        $sort = in_array($this->sort, self::COLUMNAS, true) ? $this->sort : 'fecha';
        $direction = $this->direction === 'asc' ? 'asc' : 'desc';
        $recibos = $this->formatearColeccionMonetaria($listar->ejecutar($filtros, $sort, $direction), $contenedor, ['monto', 'saldo_favor_generado']);
        $this->aplicarLetra($recibos, static fn (array $recibo): string => (string) ($recibo['cliente_nombre'] ?? ''));
        $total = count($recibos);
        $paginas = max(1, (int) ceil($total / $this->porPaginaValido()));
        $pagina = min(max(1, (int) $this->getPage()), $paginas);
        $monedas = [];

        foreach ($listar->ejecutar([], 'moneda', 'asc') as $recibo) {
            $codigo = (string) ($recibo['moneda_codigo'] ?? '');

            if ($codigo !== '') {
                $monedas[$codigo] = (string) ($recibo['moneda_nombre'] ?? $codigo);
            }
        }

        $vista = view('cuentas-corrientes::livewire.recibos', [
            'recibos' => array_slice($recibos, ($pagina - 1) * $this->porPaginaValido(), $this->porPaginaValido()),
            'total' => $total,
            'pagina' => $pagina,
            'paginas' => $paginas,
            'monedas' => $monedas,
            'puedeAnular' => $this->permitido('cuentascorrientes.pagos'),
        ])->extends('core::layouts.base', ['title' => 'Recibos'])->section('contenido');

        return $vista;
    }

    private function usuarioId(): int
    {
        $usuario = session('usuario_logueado', []);
        $usuarioId = is_array($usuario) ? max(0, (int) ($usuario['id'] ?? 0)) : 0;

        return $usuarioId;
    }
}
