<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuestos;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Ventas\Clientes\Application\ListarClientes;
use Ventas\Clientes\Domain\Entidades\Cliente;
use Ventas\Core\Application\OrdenamientoListado;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\ListasPrecios\Application\ObtenerListaPrecioPredeterminada;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;
use Ventas\Presupuestos\Application\BuscarPresupuestoPorId;
use Ventas\Presupuestos\Application\GenerarPdfPresupuesto;
use Ventas\Presupuestos\Application\ListarPresupuestosVista;
use Ventas\Presupuestos\Application\ObtenerArchivoPdfPresupuesto;
use Ventas\Presupuestos\Application\ObtenerDetallePresupuesto;
use Ventas\Presupuestos\Application\RenderizarTicketPresupuesto;
use Ventas\Presupuestos\Domain\Entidades\DetallePresupuesto;
use Ventas\Presupuestos\Domain\Entidades\Presupuesto;
use Ventas\Productos\Application\BuscarProductosParaVenta;
use Ventas\Ventas\Domain\Servicios\CalculadoraImportesVenta;

final class PresupuestosController extends Controller
{
    private const LIMITE = 20;

    public function index(Request $request, Container $container): View|Response
    {
        $q = trim((string) $request->query('q', ''));
        $ordenamiento = OrdenamientoListado::resolver(
            (string) $request->query('sort', 'id'),
            (string) $request->query('direction', 'desc'),
            ['id', 'cliente', 'fecha', 'subtotal', 'descuento', 'total'],
            'id',
            'desc'
        );
        $presupuestos = $this->presupuestosParaIndice(
            $container,
            $q,
            $ordenamiento['sort'],
            $ordenamiento['direction']
        );
        $vista = view('presupuestos.index', [
            'q' => $q,
            'presupuestos' => $this->paginar($presupuestos, $request, [
                'q' => $q,
                'sort' => $ordenamiento['sort'],
                'direction' => $ordenamiento['direction'],
            ]),
            'sort' => $ordenamiento['sort'],
            'direction' => $ordenamiento['direction'],
        ]);

        $respuesta = $request->ajax()
            ? response($vista->fragment('listado'))
            : $vista;

        return $respuesta;
    }

    public function buscar(Request $request, Container $container): JsonResponse
    {
        $ordenamiento = OrdenamientoListado::resolver(
            (string) $request->query('sort', 'id'),
            (string) $request->query('direction', 'desc'),
            ['id', 'cliente', 'fecha', 'subtotal', 'descuento', 'total'],
            'id',
            'desc'
        );
        $presupuestos = $this->presupuestosParaIndice(
            $container,
            trim((string) $request->query('q', '')),
            $ordenamiento['sort'],
            $ordenamiento['direction']
        );
        $respuesta = response()->json($presupuestos);

        return $respuesta;
    }

    public function clientes(Request $request, Container $container): JsonResponse
    {
        $respuesta = response()->json($this->clientesJson($container, trim((string) $request->query('q', ''))));

        return $respuesta;
    }

    public function productos(Request $request, Container $container): JsonResponse
    {
        $respuesta = response()->json($this->productosJson($container, trim((string) $request->query('q', ''))));

        return $respuesta;
    }

    public function show(int $id, Container $container): View
    {
        $presupuesto = $this->presupuestoJson($container, $id);
        $vista = view('presupuestos.show', [
            'presupuesto' => $presupuesto,
            'existe' => $presupuesto !== null,
        ]);

        return $vista;
    }

    public function store(): JsonResponse
    {
        $respuesta = response()->json([
            'ok' => false,
            'error' => 'Crear presupuesto requiere caso de uso modular en src/presupuestos.',
        ], 422);

        return $respuesta;
    }

    public function update(): JsonResponse
    {
        $respuesta = response()->json([
            'ok' => false,
            'error' => 'Actualizar presupuesto requiere caso de uso modular en src/presupuestos.',
        ], 422);

        return $respuesta;
    }

    public function destroy(): JsonResponse
    {
        $respuesta = response()->json([
            'ok' => false,
            'error' => 'Eliminar presupuesto requiere caso de uso modular en src/presupuestos.',
        ], 422);

        return $respuesta;
    }

    public function pdf(int $id, Container $container): Response
    {
        /** @var GenerarPdfPresupuesto $generarPdfPresupuesto */
        $generarPdfPresupuesto = $container->get(GenerarPdfPresupuesto::class);
        /** @var ObtenerArchivoPdfPresupuesto $obtenerArchivoPdfPresupuesto */
        $obtenerArchivoPdfPresupuesto = $container->get(ObtenerArchivoPdfPresupuesto::class);
        $generado = $generarPdfPresupuesto->ejecutar($id);
        $archivo = ($generado['ok'] ?? false) === true ? $obtenerArchivoPdfPresupuesto->ejecutar($id) : ['ok' => false];
        $respuesta = ($archivo['ok'] ?? false) === true
            ? response((string) $archivo['contenido'], 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.(string) ($archivo['nombre'] ?? 'presupuesto.pdf').'"',
            ])
            : response()->json([
                'ok' => false,
                'error' => (string) ($generado['error'] ?? 'No se pudo obtener el PDF.'),
            ], 404);

        return $respuesta;
    }

    public function ticket(int $id, Request $request, Container $container): Response
    {
        /** @var RenderizarTicketPresupuesto $renderizarTicketPresupuesto */
        $renderizarTicketPresupuesto = $container->get(RenderizarTicketPresupuesto::class);
        $resultado = $renderizarTicketPresupuesto->ejecutar($id, (bool) $request->boolean('auto_print', false));
        $respuesta = ($resultado['ok'] ?? false) === true
            ? response((string) ($resultado['html'] ?? ''), 200, ['Content-Type' => 'text/html; charset=UTF-8'])
            : response()->json($resultado, 404);

        return $respuesta;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function presupuestosParaIndice(
        Container $container,
        string $q,
        string $sort,
        string $direction
    ): array {
        /** @var ListarPresupuestosVista $listarPresupuestosVista */
        $listarPresupuestosVista = $container->get(ListarPresupuestosVista::class);
        $presupuestos = $listarPresupuestosVista->ejecutar($q, $sort, $direction);

        return $presupuestos;
    }

    private function presupuestoJson(Container $container, int $id): ?array
    {
        /** @var BuscarPresupuestoPorId $buscarPresupuestoPorId */
        $buscarPresupuestoPorId = $container->get(BuscarPresupuestoPorId::class);
        /** @var ObtenerDetallePresupuesto $obtenerDetallePresupuesto */
        $obtenerDetallePresupuesto = $container->get(ObtenerDetallePresupuesto::class);
        $presupuesto = $buscarPresupuestoPorId->ejecutar($id);
        $datos = null;

        if ($presupuesto instanceof Presupuesto) {
            /** @var FormateadorMoneda $formateadorMoneda */
            $formateadorMoneda = $container->get(FormateadorMoneda::class);
            /** @var CalculadoraImportesVenta $calculadoraImportes */
            $calculadoraImportes = $container->get(CalculadoraImportesVenta::class);
            $contexto = $presupuesto->contextoMonetario();
            $detalles = $this->detallesJson(
                $obtenerDetallePresupuesto->ejecutar($id),
                $contexto,
                $formateadorMoneda,
                $calculadoraImportes
            );
            $subtotal = $this->subtotal($detalles, $contexto, $calculadoraImportes);
            $descuento = $this->descuento($detalles, $contexto, $calculadoraImportes);
            $datos = [
                'id' => $presupuesto->id(),
                'fecha' => $presupuesto->fecha(),
                'cliente' => $presupuesto->clienteNombre(),
                'usuario' => $presupuesto->usuarioNombre(),
                'moneda_codigo' => $contexto->codigo(),
                'subtotal' => $subtotal,
                'subtotal_formateado' => $formateadorMoneda->formatearContexto($subtotal, $contexto),
                'descuento' => $descuento,
                'descuento_formateado' => $formateadorMoneda->formatearContexto($descuento, $contexto),
                'total' => $presupuesto->total(),
                'total_formateado' => $formateadorMoneda->formatearContexto($presupuesto->total(), $contexto),
                'detalles' => $detalles,
            ];
        }

        return $datos;
    }

    /**
     * @param  array<int, DetallePresupuesto>  $detalles
     * @return array<int, array<string, mixed>>
     */
    private function detallesJson(
        array $detalles,
        ContextoMonetario $contexto,
        FormateadorMoneda $formateadorMoneda,
        CalculadoraImportesVenta $calculadoraImportes
    ): array {
        $datos = [];

        foreach ($detalles as $detalle) {
            if ($detalle instanceof DetallePresupuesto) {
                $bruto = $calculadoraImportes->multiplicar(
                    $detalle->cantidad(),
                    $detalle->precioUnit(),
                    $contexto->decimales()
                );
                $datos[] = [
                    'id' => $detalle->id(),
                    'id_producto' => $detalle->idProducto(),
                    'producto' => $detalle->productoNombre(),
                    'cantidad' => $detalle->cantidad(),
                    'precio_unit' => $detalle->precioUnit(),
                    'precio_unit_formateado' => $formateadorMoneda->formatearContexto($detalle->precioUnit(), $contexto),
                    'descuento' => $detalle->descuento(),
                    'subtotal_bruto' => $bruto,
                    'subtotal' => $detalle->subtotal(),
                    'subtotal_formateado' => $formateadorMoneda->formatearContexto($detalle->subtotal(), $contexto),
                ];
            }
        }

        return $datos;
    }

    /**
     * @param  array<int, array<string, mixed>>  $detalles
     */
    private function subtotal(
        array $detalles,
        ContextoMonetario $contexto,
        CalculadoraImportesVenta $calculadoraImportes
    ): string
    {
        $subtotal = '0';

        foreach ($detalles as $detalle) {
            $subtotal = $calculadoraImportes->sumar(
                $subtotal,
                (string) ($detalle['subtotal_bruto'] ?? '0'),
                $contexto->decimales()
            );
        }

        return $subtotal;
    }

    /**
     * @param  array<int, array<string, mixed>>  $detalles
     */
    private function descuento(
        array $detalles,
        ContextoMonetario $contexto,
        CalculadoraImportesVenta $calculadoraImportes
    ): string
    {
        $descuento = '0';

        foreach ($detalles as $detalle) {
            $diferencia = bcsub(
                (string) ($detalle['subtotal_bruto'] ?? '0'),
                (string) ($detalle['subtotal'] ?? '0'),
                30
            );
            $descuento = $calculadoraImportes->sumar(
                $descuento,
                $diferencia,
                $contexto->decimales()
            );
        }

        return $descuento;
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
     * @return array<int, array<string, mixed>>
     */
    private function productosJson(Container $container, string $texto): array
    {
        $productos = [];

        if ($texto !== '') {
            /** @var BuscarProductosParaVenta $buscarProductosParaVenta */
            $buscarProductosParaVenta = $container->get(BuscarProductosParaVenta::class);
            /** @var ObtenerListaPrecioPredeterminada $obtenerListaPrecioPredeterminada */
            $obtenerListaPrecioPredeterminada = $container->get(ObtenerListaPrecioPredeterminada::class);
            $productos = $buscarProductosParaVenta->ejecutar(
                $texto,
                preg_match('/^\d+$/', $texto) === 1 ? 'codigo' : 'texto',
                $obtenerListaPrecioPredeterminada->ejecutar(),
                self::LIMITE
            );
        }

        return $productos;
    }

    /**
     * @param  array<int, array<string, mixed>>  $presupuestos
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function paginar(array $presupuestos, Request $request, array $query): LengthAwarePaginator
    {
        $pagina = max(1, (int) $request->query('page', 1));
        $porPagina = 10;
        $items = array_slice($presupuestos, ($pagina - 1) * $porPagina, $porPagina);
        $paginador = new LengthAwarePaginator(
            $items,
            count($presupuestos),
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
