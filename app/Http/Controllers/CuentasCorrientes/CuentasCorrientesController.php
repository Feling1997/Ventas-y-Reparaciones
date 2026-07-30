<?php

declare(strict_types=1);

namespace App\Http\Controllers\CuentasCorrientes;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Ventas\Clientes\Application\ListarClientes;
use Ventas\Clientes\Domain\Entidades\Cliente;
use Ventas\Configuracion\Application\ObtenerConfiguracionFiscal;
use Ventas\Core\Application\OrdenamientoListado;
use Ventas\Core\Domain\Servicios\FormatoImpresionComprobante;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\CuentasCorrientes\Application\BuscarCuentaCorrientePorId;
use Ventas\CuentasCorrientes\Application\BuscarReciboCuentaCorriente;
use Ventas\CuentasCorrientes\Application\ListarCuentasVencidas;
use Ventas\CuentasCorrientes\Application\ListarCuotasPendientes;
use Ventas\CuentasCorrientes\Application\ListarCuotasPendientesDetalle;
use Ventas\CuentasCorrientes\Application\MarcarAlertasLeidas;
use Ventas\CuentasCorrientes\Application\MarcarCuentaVencidaLeida;
use Ventas\CuentasCorrientes\Application\ObtenerCantidadVencidasNoLeidas;
use Ventas\CuentasCorrientes\Application\ObtenerResumenGeneralCuentaCorriente;
use Ventas\CuentasCorrientes\Application\RegistrarPagoCuentaCorriente;

final class CuentasCorrientesController extends Controller
{
    private const LIMITE = 20;

    public function index(Request $request, Container $container): View
    {
        $buscar = trim((string) $request->query('q', ''));
        $ordenamiento = OrdenamientoListado::resolver(
            (string) $request->query('sort', 'vencimiento'),
            (string) $request->query('direction', 'asc'),
            ['cliente', 'concepto', 'vencimiento', 'monto', 'pendiente', 'estado'],
            'vencimiento',
            'asc'
        );
        $cuotas = $this->cuotasDetalle($container, $buscar, $ordenamiento['sort'], $ordenamiento['direction']);
        $vista = view('cuentas-corrientes.index', [
            'q' => $buscar,
            'cuotas' => $this->paginar($cuotas, $request, [
                'q' => $buscar,
                'sort' => $ordenamiento['sort'],
                'direction' => $ordenamiento['direction'],
            ]),
            'resumen' => $this->resumenDatos($container),
            'sort' => $ordenamiento['sort'],
            'direction' => $ordenamiento['direction'],
        ]);

        return $vista;
    }

    public function buscarCliente(Request $request, Container $container): JsonResponse
    {
        $respuesta = response()->json($this->clientesJson($container, trim((string) $request->query('q', ''))));

        return $respuesta;
    }

    public function buscarCuenta(Request $request, Container $container): JsonResponse
    {
        $cuenta = $this->cuenta($container, (int) $request->query('id', 0));
        $respuesta = response()->json(['cuenta' => $cuenta], $cuenta !== null ? 200 : 404);

        return $respuesta;
    }

    public function saldo(Request $request, Container $container): JsonResponse
    {
        $cuenta = $this->cuenta($container, (int) $request->query('id', 0));
        $respuesta = response()->json([
            'id' => (int) ($cuenta['id'] ?? 0),
            'cliente' => (string) ($cuenta['cliente_nombre'] ?? ''),
            'saldo' => (float) ($cuenta['saldo'] ?? 0),
            'estado' => (string) ($cuenta['estado'] ?? ''),
        ], $cuenta !== null ? 200 : 404);

        return $respuesta;
    }

    public function cuotas(Request $request, Container $container): JsonResponse
    {
        /** @var ListarCuotasPendientes $listarCuotasPendientes */
        $listarCuotasPendientes = $container->get(ListarCuotasPendientes::class);
        $cuotas = array_slice($listarCuotasPendientes->ejecutar((int) $request->query('id', 0)), 0, self::LIMITE);
        $respuesta = response()->json([
            'data' => $cuotas,
            'limite' => self::LIMITE,
        ]);

        return $respuesta;
    }

    public function registrarPago(Request $request, Container $container): JsonResponse
    {
        /** @var RegistrarPagoCuentaCorriente $registrarPagoCuentaCorriente */
        $registrarPagoCuentaCorriente = $container->get(RegistrarPagoCuentaCorriente::class);
        $resultado = $registrarPagoCuentaCorriente->ejecutar(
            (int) $request->input('id_cuenta', 0),
            (int) $request->input('id_cuota', 0),
            (float) $request->input('importe', 0),
            trim((string) $request->input('observacion', '')),
            $this->idUsuario($request),
            (string) $request->input('forma_pago', 'EFECTIVO'),
            $request->filled('tipo_tarjeta') ? (string) $request->input('tipo_tarjeta') : null,
            $request->filled('cuotas_tarjeta') ? (int) $request->input('cuotas_tarjeta') : null
        );
        $resultado['url_recibo'] = ($resultado['ok'] ?? false) === true
            ? route('cuentas-corrientes.recibo', ['id' => (int) ($resultado['id_recibo'] ?? 0)])
            : '';
        $respuesta = response()->json($resultado, ($resultado['ok'] ?? false) === true ? 200 : 422);

        return $respuesta;
    }

    public function recibo(int $id, Container $container): Response
    {
        /** @var BuscarReciboCuentaCorriente $buscarReciboCuentaCorriente */
        $buscarReciboCuentaCorriente = $container->get(BuscarReciboCuentaCorriente::class);
        /** @var ObtenerConfiguracionFiscal $obtenerConfiguracionFiscal */
        $obtenerConfiguracionFiscal = $container->get(ObtenerConfiguracionFiscal::class);
        $recibo = $buscarReciboCuentaCorriente->ejecutar($id);
        $configuracionFiscal = $obtenerConfiguracionFiscal->ejecutar();
        $empresa = is_array($configuracionFiscal['empresa'] ?? null) ? $configuracionFiscal['empresa'] : [];
        $formato = new FormatoImpresionComprobante;
        $respuesta = response()->view('cuentas-corrientes.recibo', [
            'recibo' => $recibo,
            'existe' => $recibo !== null,
            'empresa' => $empresa,
            'medidas' => $formato->medidas((string) ($empresa['formato_impresion_ticket'] ?? '80')),
        ], $recibo !== null ? 200 : 404);

        return $respuesta;
    }

    public function resumen(Request $request, Container $container): JsonResponse
    {
        $resumen = $this->resumenDatos($container);
        $resumen['pendientes'] = $this->cantidadVencidasNoLeidas(
            $container,
            $this->idUsuario($request)
        );
        $respuesta = response()->json($resumen);

        return $respuesta;
    }

    public function vencidas(Request $request, Container $container): JsonResponse
    {
        $idUsuario = $this->idUsuario($request);
        /** @var ListarCuentasVencidas $listarCuentasVencidas */
        $listarCuentasVencidas = $container->get(ListarCuentasVencidas::class);
        $cuentas = $listarCuentasVencidas->ejecutar($idUsuario);
        $respuesta = response()->json([
            'resumen' => [
                'total' => count($cuentas),
                'pendientes' => $this->cantidadVencidasNoLeidas($container, $idUsuario),
            ],
            'data' => $this->cuentasVencidasJson($cuentas),
        ]);

        return $respuesta;
    }

    public function marcarVencidaLeida(
        int $idCuota,
        Request $request,
        Container $container
    ): JsonResponse {
        /** @var MarcarCuentaVencidaLeida $marcarCuentaVencidaLeida */
        $marcarCuentaVencidaLeida = $container->get(MarcarCuentaVencidaLeida::class);
        $ok = $marcarCuentaVencidaLeida->ejecutar($idCuota, $this->idUsuario($request));
        $respuesta = response()->json([
            'ok' => $ok,
            'mensaje' => $ok
                ? 'Cuenta vencida marcada como leída.'
                : 'No se pudo actualizar la cuenta vencida.',
        ], $ok ? 200 : 422);

        return $respuesta;
    }

    public function marcarTodasVencidasLeidas(Request $request, Container $container): JsonResponse
    {
        /** @var MarcarAlertasLeidas $marcarAlertasLeidas */
        $marcarAlertasLeidas = $container->get(MarcarAlertasLeidas::class);
        $marcadas = $marcarAlertasLeidas->ejecutar($this->idUsuario($request));
        $respuesta = response()->json([
            'ok' => true,
            'mensaje' => $marcadas === 1
                ? 'Cuenta vencida marcada como leída.'
                : 'Cuentas vencidas marcadas como leídas.',
            'marcadas' => $marcadas,
        ]);

        return $respuesta;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function cuotasDetalle(Container $container, string $buscar, string $sort, string $direction): array
    {
        /** @var ListarCuotasPendientesDetalle $listarCuotasPendientesDetalle */
        $listarCuotasPendientesDetalle = $container->get(ListarCuotasPendientesDetalle::class);
        $cuotas = array_slice($listarCuotasPendientesDetalle->ejecutar($buscar, 'todos', $sort, $direction), 0, self::LIMITE);

        return $cuotas;
    }

    private function cuenta(Container $container, int $id): ?array
    {
        /** @var BuscarCuentaCorrientePorId $buscarCuentaCorrientePorId */
        $buscarCuentaCorrientePorId = $container->get(BuscarCuentaCorrientePorId::class);
        $cuenta = $buscarCuentaCorrientePorId->ejecutar($id);

        return $cuenta;
    }

    /**
     * @return array<string, mixed>
     */
    private function resumenDatos(Container $container): array
    {
        /** @var ObtenerResumenGeneralCuentaCorriente $obtenerResumenGeneralCuentaCorriente */
        $obtenerResumenGeneralCuentaCorriente = $container->get(ObtenerResumenGeneralCuentaCorriente::class);
        $resumen = $obtenerResumenGeneralCuentaCorriente->ejecutar();

        return $resumen;
    }

    private function cantidadVencidasNoLeidas(Container $container, int $idUsuario): int
    {
        /** @var ObtenerCantidadVencidasNoLeidas $obtenerCantidadVencidasNoLeidas */
        $obtenerCantidadVencidasNoLeidas = $container->get(ObtenerCantidadVencidasNoLeidas::class);
        $cantidad = $obtenerCantidadVencidasNoLeidas->ejecutar($idUsuario);

        return $cantidad;
    }

    /**
     * @param  array<int, array<string, mixed>>  $cuentas
     * @return array<int, array<string, mixed>>
     */
    private function cuentasVencidasJson(array $cuentas): array
    {
        $datos = [];

        foreach ($cuentas as $cuenta) {
            $datos[] = [
                'id_cuota' => (int) ($cuenta['id_cuota'] ?? 0),
                'id_cuenta' => (int) ($cuenta['id_cuenta'] ?? 0),
                'cliente' => (string) ($cuenta['cliente'] ?? ''),
                'concepto' => (string) ($cuenta['concepto'] ?? ''),
                'vencimiento' => (string) ($cuenta['vencimiento'] ?? ''),
                'importe' => (float) ($cuenta['importe'] ?? 0),
                'leida' => (int) ($cuenta['leida'] ?? 0) === 1,
            ];
        }

        return $datos;
    }

    private function idUsuario(Request $request): int
    {
        $usuario = $request->session()->get('usuario_logueado', []);

        if (! is_array($usuario) || $usuario === []) {
            $usuario = isset($_SESSION['usuario_logueado']) && is_array($_SESSION['usuario_logueado'])
                ? $_SESSION['usuario_logueado']
                : [];
        }

        $idUsuario = is_array($usuario) ? (int) ($usuario['id'] ?? 0) : 0;

        return max(0, $idUsuario);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function clientesJson(Container $container, string $texto): array
    {
        /** @var ListarClientes $listarClientes */
        $listarClientes = $container->get(ListarClientes::class);
        $textoNormalizado = mb_strtolower($texto);
        $clientes = [];

        if ($textoNormalizado !== '') {
            foreach ($listarClientes->ejecutar() as $cliente) {
                $coincide = $cliente instanceof Cliente
                    && (str_contains(mb_strtolower($cliente->nombre()), $textoNormalizado)
                        || str_contains(mb_strtolower((string) $cliente->documento()), $textoNormalizado)
                        || str_contains(mb_strtolower((string) $cliente->telefono()), $textoNormalizado));

                if ($coincide && count($clientes) < self::LIMITE) {
                    $clientes[] = [
                        'id' => $cliente->id(),
                        'nombre' => $cliente->nombre(),
                        'documento' => $cliente->documento(),
                        'telefono' => $cliente->telefono(),
                    ];
                }
            }
        }

        return $clientes;
    }

    /**
     * @param  array<int, array<string, mixed>>  $cuotas
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function paginar(array $cuotas, Request $request, array $query): LengthAwarePaginator
    {
        $pagina = max(1, (int) $request->query('page', 1));
        $porPagina = 10;
        $items = array_slice($cuotas, ($pagina - 1) * $porPagina, $porPagina);
        $paginador = new LengthAwarePaginator(
            $items,
            count($cuotas),
            $porPagina,
            $pagina,
            [
                'path' => $request->url(),
                'query' => array_filter($query, static fn (string $valor): bool => $valor !== ''),
            ]
        );

        return $paginador;
    }
}
