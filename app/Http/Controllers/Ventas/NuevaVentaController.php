<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ventas;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Ventas\Configuracion\Application\ObtenerConfiguracionVenta;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\ListasPrecios\Application\ListarListasPrecios;
use Ventas\ListasPrecios\Application\ObtenerListaPrecioPredeterminada;
use Ventas\ListasPrecios\Domain\Entidades\ListaPrecio;
use Ventas\Presupuestos\Application\CrearPresupuestoDesdeCarrito;
use Ventas\Productos\Application\BuscarProductosParaVenta;
use Ventas\Productos\Application\ObtenerProductoParaVenta;
use Ventas\Ventas\Application\ConfirmarVenta;
use Ventas\Ventas\Application\ConsultarVentas;
use Ventas\Ventas\Application\NuevaVenta\ActualizarItemCarritoVenta;
use Ventas\Ventas\Application\NuevaVenta\AgregarItemCarritoVenta;
use Ventas\Ventas\Application\NuevaVenta\CalcularTotalCarritoVenta;
use Ventas\Ventas\Application\NuevaVenta\ListarClientesVenta;
use Ventas\Ventas\Application\NuevaVenta\ObtenerCarritoVenta;
use Ventas\Ventas\Application\NuevaVenta\ObtenerInicioVentas;
use Ventas\Ventas\Application\NuevaVenta\ObtenerUsuarioActual;
use Ventas\Ventas\Application\NuevaVenta\QuitarItemCarritoVenta;
use Ventas\Ventas\Application\NuevaVenta\VaciarCarritoVenta;
use Ventas\Ventas\Application\ObtenerComprobanteVenta;
use Ventas\Ventas\Application\ObtenerTiposComprobanteVenta;
use Ventas\Ventas\Application\RenderizarTicketVenta;

final class NuevaVentaController extends Controller
{
    private const LIMITE_BUSQUEDA = 20;

    public function index(Container $container): View
    {
        /** @var ObtenerInicioVentas $obtenerInicioVentas */
        $obtenerInicioVentas = $container->get(ObtenerInicioVentas::class);
        /** @var ObtenerConfiguracionVenta $obtenerConfiguracionVenta */
        $obtenerConfiguracionVenta = $container->get(ObtenerConfiguracionVenta::class);
        /** @var ObtenerTiposComprobanteVenta $obtenerTiposComprobanteVenta */
        $obtenerTiposComprobanteVenta = $container->get(ObtenerTiposComprobanteVenta::class);
        $tiposComprobante = $obtenerTiposComprobanteVenta->ejecutar();
        $vista = view('ventas.nueva', [
            'inicio' => $obtenerInicioVentas->ejecutar(),
            'configuracionVenta' => $obtenerConfiguracionVenta->ejecutar(),
            'carrito' => $this->carritoPayload($container),
            'listasPrecios' => $this->listasPrecios($container),
            'idListaPredeterminada' => $this->idListaPrecio($container, 0),
            'tiposComprobante' => $tiposComprobante,
        ]);

        return $vista;
    }

    public function consultar(Request $request, Container $container): View
    {
        $filtros = [
            'q' => trim((string) $request->query('q', '')),
            'fecha_desde' => trim((string) $request->query('fecha_desde', '')),
            'fecha_hasta' => trim((string) $request->query('fecha_hasta', '')),
            'tipo_comprobante' => max(0, (int) $request->query('tipo_comprobante', 0)),
            'sort' => trim((string) $request->query('sort', 'fecha')),
            'direction' => trim((string) $request->query('direction', 'desc')),
            'pagina' => max(1, (int) $request->query('page', 1)),
        ];
        /** @var ConsultarVentas $consultarVentas */
        $consultarVentas = $container->get(ConsultarVentas::class);
        $resultado = $consultarVentas->ejecutar($filtros);
        $filtros['sort'] = $resultado['sort'];
        $filtros['direction'] = $resultado['direction'];
        $ventas = new LengthAwarePaginator(
            $resultado['items'],
            $resultado['total'],
            $resultado['por_pagina'],
            $resultado['pagina'],
            [
                'path' => route('ventas.consultar'),
                'query' => array_filter(
                    $filtros,
                    static fn (mixed $valor, string $clave): bool => $clave !== 'pagina' && $valor !== '',
                    ARRAY_FILTER_USE_BOTH
                ),
            ]
        );
        $vista = view('ventas.consultar', [
            'ventas' => $ventas,
            'filtros' => $filtros,
            'tiposComprobante' => [97 => 'Ticket'],
            'planesPago' => [
                'CONTADO' => 'Contado',
                'CUENTA_CORRIENTE' => 'Cuenta corriente',
            ],
        ]);

        return $vista;
    }

    public function buscarProductos(Request $request, Container $container): JsonResponse
    {
        $productos = $this->productosParaVenta(
            $container,
            trim((string) $request->query('q', '')),
            (int) $request->query('id_lista_precio', 0)
        );
        $respuesta = response()->json($productos);

        return $respuesta;
    }

    public function buscarClientes(Request $request, Container $container): JsonResponse
    {
        $clientes = $this->clientesParaVenta($container, trim((string) $request->query('q', '')));
        $respuesta = response()->json($clientes);

        return $respuesta;
    }

    public function carrito(Container $container): JsonResponse
    {
        $respuesta = response()->json($this->carritoPayload($container));

        return $respuesta;
    }

    public function agregarItem(Request $request, Container $container): JsonResponse
    {
        /** @var AgregarItemCarritoVenta $agregarItemCarritoVenta */
        $agregarItemCarritoVenta = $container->get(AgregarItemCarritoVenta::class);
        $resultado = $agregarItemCarritoVenta->ejecutar(
            (int) $request->input('id_producto', 0),
            (float) $request->input('cantidad', 1),
            (float) $request->input('descuento', 0),
            trim((string) $request->input('precio_manual_raw', '')),
            (float) $request->input('precio_manual', 0),
            (bool) $request->boolean('aplicar_lista_existente', false),
            trim((string) $request->input('buscar_producto', '')),
            $this->idListaPrecio($container, (int) $request->input('id_lista_precio', 0))
        );
        $respuesta = response()->json($this->resultadoCarrito($container, $resultado), ($resultado['ok'] ?? false) === true ? 200 : 422);

        return $respuesta;
    }

    public function actualizarItem(Request $request, Container $container): JsonResponse
    {
        /** @var ActualizarItemCarritoVenta $actualizarItemCarritoVenta */
        $actualizarItemCarritoVenta = $container->get(ActualizarItemCarritoVenta::class);
        $resultado = $actualizarItemCarritoVenta->ejecutar(
            (int) $request->input('idx', 0),
            (float) $request->input('cantidad', 1),
            (float) $request->input('precio_unit', 0),
            (float) $request->input('descuento', 0)
        );
        $respuesta = response()->json($this->resultadoCarrito($container, $resultado), ($resultado['ok'] ?? false) === true ? 200 : 422);

        return $respuesta;
    }

    public function quitarItem(int $id, Request $request, Container $container): JsonResponse
    {
        /** @var QuitarItemCarritoVenta $quitarItemCarritoVenta */
        $quitarItemCarritoVenta = $container->get(QuitarItemCarritoVenta::class);
        $carrito = $quitarItemCarritoVenta->ejecutar($id, (int) $request->input('id_producto', 0));
        $respuesta = response()->json($this->carritoPayloadDesdeCarrito($container, $carrito));

        return $respuesta;
    }

    public function vaciar(Container $container): JsonResponse
    {
        /** @var VaciarCarritoVenta $vaciarCarritoVenta */
        $vaciarCarritoVenta = $container->get(VaciarCarritoVenta::class);
        $carrito = $vaciarCarritoVenta->ejecutar();
        $respuesta = response()->json($this->carritoPayloadDesdeCarrito($container, $carrito));

        return $respuesta;
    }

    public function confirmar(Request $request, Container $container): JsonResponse
    {
        $tipoComprobante = (int) $request->input('tipo_comprobante', 97);
        $estado = 200;

        if ($tipoComprobante === 99) {
            /** @var ObtenerUsuarioActual $obtenerUsuarioActual */
            $obtenerUsuarioActual = $container->get(ObtenerUsuarioActual::class);
            $usuario = $obtenerUsuarioActual->ejecutar();
            /** @var CrearPresupuestoDesdeCarrito $crearPresupuesto */
            $crearPresupuesto = $container->get(CrearPresupuestoDesdeCarrito::class);
            $resultado = $crearPresupuesto->ejecutar(
                (int) $request->input('id_cliente', 1),
                (int) ($usuario['id'] ?? 0),
                [
                    'id_lista_precio' => (int) $request->input('id_lista_precio', 0),
                    'plan_pago' => (string) $request->input('plan_pago', 'CONTADO'),
                    'medio_pago' => (string) $request->input('medio_pago', 'EFECTIVO'),
                ]
            );
            $idPresupuesto = (int) ($resultado['id_presupuesto'] ?? 0);
            $resultado['id_operacion'] = $idPresupuesto;
            $resultado['tipo_operacion'] = 'presupuesto';
            $resultado['mensaje'] = ($resultado['ok'] ?? false) === true ? 'Operación guardada correctamente.' : '';
            $resultado['url_impresion'] = $idPresupuesto > 0
                ? route('presupuestos.ticket', ['id' => $idPresupuesto])
                : '';
            $estado = ($resultado['ok'] ?? false) === true ? 200 : 422;
        } else {
            /** @var ConfirmarVenta $confirmarVenta */
            $confirmarVenta = $container->get(ConfirmarVenta::class);
            $resultado = $confirmarVenta->ejecutar([
                'id_cliente' => (int) $request->input('id_cliente', 1),
                'id_usuario' => (int) $request->input('id_usuario', 0),
                'tipo_comprobante' => $tipoComprobante,
                'id_lista_precio' => (int) $request->input('id_lista_precio', 0),
                'plan_pago' => (string) $request->input('plan_pago', 'CONTADO'),
                'medio_pago' => (string) $request->input('medio_pago', 'EFECTIVO'),
                'tipo_tarjeta' => (string) $request->input('tipo_tarjeta', ''),
                'cuotas_tarjeta' => (int) $request->input('cuotas_tarjeta', 1),
                'imprimir_ticket' => false,
                'cc_cuotas' => (int) $request->input('cc_cuotas', 1),
                'cc_fecha_inicio' => (string) $request->input('cc_fecha_inicio', ''),
                'cc_observaciones' => trim((string) $request->input('cc_observaciones', '')),
                'cc_tipo_interes' => (string) $request->input('cc_tipo_interes', 'TOTAL'),
                'cc_interes' => (float) $request->input('cc_interes', 0),
                'cc_modalidad_vencimiento' => (string) $request->input('cc_modalidad_vencimiento', 'INTERVALO'),
                'cc_intervalo_cantidad' => (int) $request->input('cc_intervalo_cantidad', 1),
                'cc_intervalo_unidad' => (string) $request->input('cc_intervalo_unidad', 'MESES'),
                'cc_dia_fijo' => $request->input('cc_dia_fijo'),
            ]);
            $idVenta = (int) ($resultado['id_venta'] ?? 0);
            $resultado['id_operacion'] = $idVenta;
            $resultado['tipo_operacion'] = 'ticket';
            $resultado['mensaje'] = ($resultado['ok'] ?? false) === true ? 'Operación guardada correctamente.' : (string) ($resultado['mensaje'] ?? '');
            $resultado['url_impresion'] = $idVenta > 0
                ? route('ventas.imprimir', ['id' => $idVenta])
                : '';
            $estado = ($resultado['ok'] ?? false) === true ? 200 : 422;
        }

        $respuesta = response()->json($resultado, $estado);

        return $respuesta;
    }

    public function show(int $id, Container $container): Response
    {
        /** @var ObtenerComprobanteVenta $obtenerComprobanteVenta */
        $obtenerComprobanteVenta = $container->get(ObtenerComprobanteVenta::class);
        $venta = $obtenerComprobanteVenta->ejecutar($id);
        $respuesta = response()->view('ventas.show', [
            'comprobante' => $venta,
            'existe' => $venta !== null,
        ], $venta !== null ? 200 : 404);

        return $respuesta;
    }

    public function imprimir(int $id, Request $request, Container $container): Response
    {
        /** @var RenderizarTicketVenta $renderizarTicketVenta */
        $renderizarTicketVenta = $container->get(RenderizarTicketVenta::class);
        $resultado = $renderizarTicketVenta->ejecutar($id, (bool) $request->boolean('auto_print', false));
        $respuesta = ($resultado['ok'] ?? false) === true
            ? response((string) ($resultado['html'] ?? ''), 200, ['Content-Type' => 'text/html; charset=UTF-8'])
            : response()->json($resultado, 404);

        return $respuesta;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function productosParaVenta(Container $container, string $texto, int $idListaPrecio): array
    {
        /** @var BuscarProductosParaVenta $buscarProductosParaVenta */
        $buscarProductosParaVenta = $container->get(BuscarProductosParaVenta::class);
        $productos = $buscarProductosParaVenta->ejecutar(
            $texto,
            $this->modoBusqueda($texto),
            $this->idListaPrecio($container, $idListaPrecio),
            self::LIMITE_BUSQUEDA
        );

        return $this->productosJson($container, $productos);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function clientesParaVenta(Container $container, string $texto): array
    {
        /** @var ListarClientesVenta $listarClientesVenta */
        $listarClientesVenta = $container->get(ListarClientesVenta::class);
        $textoNormalizado = mb_strtolower($texto);
        $clientes = [];

        if ($textoNormalizado !== '') {
            foreach ($listarClientesVenta->ejecutar() as $cliente) {
                $nombre = mb_strtolower((string) ($cliente['nombre'] ?? ''));
                $documento = mb_strtolower((string) ($cliente['numero_documento'] ?? ''));
                $coincide = str_contains($nombre, $textoNormalizado) || str_contains($documento, $textoNormalizado);

                if ($coincide && count($clientes) < self::LIMITE_BUSQUEDA) {
                    $clientes[] = [
                        'id' => (int) ($cliente['id'] ?? 0),
                        'nombre' => (string) ($cliente['nombre'] ?? ''),
                        'documento' => (string) ($cliente['numero_documento'] ?? ''),
                        'telefono' => (string) ($cliente['telefono'] ?? ''),
                    ];
                }
            }
        }

        return $clientes;
    }

    private function modoBusqueda(string $texto): string
    {
        $modo = preg_match('/^\d+$/', $texto) === 1 ? 'codigo' : 'texto';

        return $modo;
    }

    private function idListaPrecio(Container $container, int $id): int
    {
        $idLista = $id;

        if ($idLista <= 0) {
            /** @var ObtenerListaPrecioPredeterminada $obtenerListaPrecioPredeterminada */
            $obtenerListaPrecioPredeterminada = $container->get(ObtenerListaPrecioPredeterminada::class);
            $idLista = $obtenerListaPrecioPredeterminada->ejecutar();
        }

        return $idLista;
    }

    /**
     * @param  array<int, array<string, mixed>>  $productos
     * @return array<int, array<string, mixed>>
     */
    private function productosJson(Container $container, array $productos): array
    {
        $datos = [];

        foreach ($productos as $producto) {
            $productoVenta = $this->productoParaVenta($container, (int) ($producto['id'] ?? 0));
            $precio = (float) ($producto['precio'] ?? 0);
            $datos[] = [
                'id' => (int) ($producto['id'] ?? 0),
                'codigo' => (string) ($producto['codigo'] ?? $productoVenta['codigo'] ?? $producto['id'] ?? ''),
                'codigo_barras' => (string) ($producto['cod_barras'] ?? ''),
                'nombre' => (string) ($producto['nombre'] ?? ''),
                'marca' => (string) ($producto['marca'] ?? $productoVenta['marca'] ?? ''),
                'rubro' => (string) ($producto['rubro'] ?? $producto['categoria'] ?? $productoVenta['rubro'] ?? $productoVenta['categoria'] ?? ''),
                'proveedor' => (string) ($producto['proveedor'] ?? $productoVenta['proveedor'] ?? ''),
                'vendidos' => (float) ($producto['vendidos'] ?? $productoVenta['vendidos'] ?? 0),
                'creado_en' => (string) ($producto['creado_en'] ?? $productoVenta['creado_en'] ?? ''),
                'precio' => $precio,
                'precio_texto' => (string) ($producto['precio_texto'] ?? ($precio > 0 ? (string) $precio : 'SIN PRECIO')),
                'sin_precio' => $precio <= 0,
                'stock' => (float) ($producto['stock_cantidad'] ?? 0),
                'stock_minimo' => 0.0,
                'stock_bajo' => false,
                'activo' => (bool) ($producto['activo'] ?? true),
            ];
        }

        return $datos;
    }

    /**
     * @return array<int, array{id: int, nombre: string}>
     */
    private function listasPrecios(Container $container): array
    {
        /** @var ListarListasPrecios $listarListasPrecios */
        $listarListasPrecios = $container->get(ListarListasPrecios::class);
        $listas = [];

        foreach ($listarListasPrecios->ejecutar(true, 'nombre ASC') as $lista) {
            if ($lista instanceof ListaPrecio) {
                $listas[] = [
                    'id' => (int) $lista->id(),
                    'nombre' => $lista->nombre(),
                ];
            }
        }

        return $listas;
    }

    /**
     * @return array<string, mixed>
     */
    private function productoParaVenta(Container $container, int $idProducto): array
    {
        /** @var ObtenerProductoParaVenta $obtenerProductoParaVenta */
        $obtenerProductoParaVenta = $container->get(ObtenerProductoParaVenta::class);
        $producto = $idProducto > 0 ? $obtenerProductoParaVenta->ejecutar($idProducto) : null;
        $datos = is_array($producto) ? $producto : [];

        return $datos;
    }

    /**
     * @return array<string, mixed>
     */
    private function resultadoCarrito(Container $container, array $resultado): array
    {
        $payload = $this->carritoPayloadDesdeCarrito($container, (array) ($resultado['carrito'] ?? []));
        $payload['ok'] = (bool) ($resultado['ok'] ?? false);
        $payload['error'] = (string) ($resultado['error'] ?? '');

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function carritoPayload(Container $container): array
    {
        /** @var ObtenerCarritoVenta $obtenerCarritoVenta */
        $obtenerCarritoVenta = $container->get(ObtenerCarritoVenta::class);
        $payload = $this->carritoPayloadDesdeCarrito($container, $obtenerCarritoVenta->ejecutar());

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function carritoPayloadDesdeCarrito(Container $container, array $carrito): array
    {
        $items = [];
        $subtotal = 0.0;
        $descuento = 0.0;

        foreach ($carrito as $idx => $item) {
            $cantidad = (float) ($item['cantidad'] ?? 0);
            $precioUnit = (float) ($item['precio_unit'] ?? 0);
            $descuentoItem = (float) ($item['descuento'] ?? 0);
            $bruto = max(0.0, $cantidad * $precioUnit);
            $descuentoMonto = max(0.0, ($bruto * min(100.0, max(0.0, $descuentoItem))) / 100);
            $subtotal += $bruto;
            $descuento += $descuentoMonto;
            $items[] = [
                'idx' => (int) $idx,
                'id_producto' => (int) ($item['id_producto'] ?? 0),
                'nombre' => (string) ($item['nombre'] ?? ''),
                'cantidad' => $cantidad,
                'precio_unit' => $precioUnit,
                'descuento' => $descuentoItem,
                'subtotal' => max(0.0, $bruto - $descuentoMonto),
            ];
        }

        /** @var CalcularTotalCarritoVenta $calcularTotalCarritoVenta */
        $calcularTotalCarritoVenta = $container->get(CalcularTotalCarritoVenta::class);
        $payload = [
            'items' => $items,
            'subtotal' => $subtotal,
            'descuento' => $descuento,
            'total' => $calcularTotalCarritoVenta->ejecutar($carrito),
            'cantidad_items' => count($items),
        ];

        return $payload;
    }
}
