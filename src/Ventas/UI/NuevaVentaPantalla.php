<?php

declare(strict_types=1);

namespace Ventas\Ventas\UI;

use Ventas\Core\Domain\Servicios\Busqueda;
use Throwable;
use Ventas\Configuracion\Application\ObtenerConfiguracionVenta;
use Ventas\Core\Domain\Servicios\PresentacionVisual;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\ListasPrecios\Application\ListarListasPrecios;
use Ventas\ListasPrecios\Application\ObtenerListaPrecioPredeterminada;
use Ventas\ListasPrecios\Domain\Entidades\ListaPrecio;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Application\ObtenerContextoMonedaPrincipal;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;
use Ventas\Presupuestos\Application\CrearPresupuestoDesdeCarrito;
use Ventas\Productos\Application\BuscarProductosParaVenta;
use Ventas\Ventas\Application\ConfirmarVenta;
use Ventas\Ventas\Application\NuevaVenta\ActualizarItemCarritoVenta;
use Ventas\Ventas\Application\NuevaVenta\AgregarItemCarritoVenta;
use Ventas\Ventas\Application\NuevaVenta\CalcularTotalCarritoVenta;
use Ventas\Ventas\Application\NuevaVenta\ListarClientesVenta;
use Ventas\Ventas\Application\NuevaVenta\ObtenerCarritoVenta;
use Ventas\Ventas\Application\NuevaVenta\ObtenerUsuarioActual;
use Ventas\Ventas\Application\NuevaVenta\QuitarItemCarritoVenta;
use Ventas\Ventas\Application\NuevaVenta\VaciarCarritoVenta;
use Ventas\Ventas\Application\ObtenerTiposComprobanteVenta;
use Ventas\Ventas\Domain\Servicios\CalculadoraFinanciacionVenta;
use Ventas\Ventas\Domain\Servicios\CalculadoraImportesVenta;
use Ventas\Ventas\Domain\Valores\TipoInteresVenta;

/**
 * Lógica de Nueva venta (UI-024), pasada sin cambios de reglas desde NuevaVentaController.
 * El carrito sigue en la sesión (casos de uso de NuevaVenta); recibe valores simples y devuelve arreglos.
 */
final class NuevaVentaPantalla
{
    public const LIMITE_BUSQUEDA = 20;

    /** Listado del buscador de artículos (tope del repositorio). */
    public const LIMITE_LISTADO = 50;

    public function __construct(private readonly Container $container) {}

    /**
     * Valores iniciales de la pantalla, con las mismas reglas que la vista anterior.
     *
     * @return array<string, mixed>
     */
    public function predeterminados(): array
    {
        $configuracion = (array) $this->container->get(ObtenerConfiguracionVenta::class)->ejecutar();
        $tipos = $this->tiposComprobante();
        $clienteId = (int) ($configuracion['cliente_predeterminado_id'] ?? $configuracion['id_cliente_predeterminado'] ?? 1);
        $clienteNombre = trim((string) ($configuracion['cliente_predeterminado_nombre'] ?? 'Consumidor Final'));
        $plan = strtoupper((string) ($configuracion['forma_pago_predeterminada'] ?? 'CONTADO'));
        $tipo = (int) ($configuracion['tipo_comprobante_predeterminado'] ?? 97);
        $lista = (int) ($configuracion['lista_precio_predeterminada_id'] ?? $configuracion['id_lista_precio_predeterminada'] ?? 0);

        foreach ($this->listasPrecios() as $disponible) {
            $nombre = mb_strtolower(trim($disponible['nombre']));

            if ($lista <= 0 && ($nombre === 'público' || $nombre === 'publico')) {
                $lista = $disponible['id'];
            }
        }

        $predeterminados = [
            'cliente_id' => $clienteId > 0 ? $clienteId : 1,
            'cliente_nombre' => $clienteNombre !== '' ? $clienteNombre : 'Consumidor Final',
            'plan_pago' => in_array($plan, ['CONTADO', 'CUENTA_CORRIENTE'], true) ? $plan : 'CONTADO',
            'medio_pago' => 'EFECTIVO',
            'tipo_comprobante' => isset($tipos[$tipo]) ? $tipo : 97,
            'interes' => PresentacionVisual::decimalEntrada((string) max(0, (float) ($configuracion['ventas_interes_predeterminado'] ?? 0))),
            'tipo_interes' => (string) ($configuracion['ventas_tipo_interes_predeterminado'] ?? 'TOTAL') === 'MENSUAL' ? 'MENSUAL' : 'TOTAL',
            'cuotas_maximas' => max(1, (int) ($configuracion['ventas_cuotas_maximas'] ?? 12)),
            'lista_precio' => $lista > 0 ? $lista : $this->idListaPrecio(0),
        ];

        return $predeterminados;
    }

    /** @return array<int, array<string, mixed>> */
    public function tiposComprobante(): array
    {
        $tipos = (array) $this->container->get(ObtenerTiposComprobanteVenta::class)->ejecutar();

        return $tipos;
    }

    /** @return list<array{id: int, nombre: string}> */
    public function listasPrecios(): array
    {
        $listas = [];

        foreach ($this->container->get(ListarListasPrecios::class)->ejecutar(true, 'nombre ASC') as $lista) {
            if ($lista instanceof ListaPrecio) {
                $listas[] = ['id' => (int) $lista->id(), 'nombre' => $lista->nombre()];
            }
        }

        return $listas;
    }

    public function contexto(): ContextoMonetario
    {
        $contexto = $this->container->get(ObtenerContextoMonedaPrincipal::class)->ejecutar();

        return $contexto;
    }

    /** @return list<array<string, mixed>> */
    public function clientes(string $texto): array
    {
        $textoNormalizado = mb_strtolower(trim($texto));
        $clientes = [];

        if ($textoNormalizado !== '') {
            foreach ($this->container->get(ListarClientesVenta::class)->ejecutar() as $cliente) {
                $nombre = mb_strtolower((string) ($cliente['nombre'] ?? ''));
                $documento = mb_strtolower((string) ($cliente['numero_documento'] ?? ''));
                $coincide = Busqueda::coincide($nombre, $textoNormalizado) || str_starts_with($documento, $textoNormalizado);

                if ($coincide && count($clientes) < self::LIMITE_BUSQUEDA) {
                    $clientes[] = [
                        'id' => (int) ($cliente['id'] ?? 0),
                        'nombre' => (string) ($cliente['nombre'] ?? ''),
                        'documento_visible' => PresentacionVisual::documento((string) ($cliente['tipo_documento'] ?? ''), (string) ($cliente['numero_documento'] ?? '')),
                        'telefono' => (string) ($cliente['telefono'] ?? ''),
                    ];
                }
            }
        }

        return $clientes;
    }

    /** @return list<array<string, mixed>> */
    public function productos(string $texto, int $idListaPrecio, int $limite = self::LIMITE_BUSQUEDA): array
    {
        $texto = trim($texto);
        $contexto = $this->contexto();
        $encontrados = $this->container->get(BuscarProductosParaVenta::class)->ejecutar(
            $texto,
            preg_match('/^\d+$/', $texto) === 1 ? 'codigo' : 'texto',
            $this->idListaPrecio($idListaPrecio),
            $limite
        );
        $productos = [];

        foreach ($encontrados as $producto) {
            $tienePrecio = ! (bool) ($producto['sin_precio'] ?? true);
            $precio = (string) ($producto['precio'] ?? '0');

            if ((bool) ($producto['activo'] ?? true)) {
                $productos[] = [
                    'id' => (int) ($producto['id'] ?? 0),
                    'codigo' => (string) ($producto['codigo'] ?? $producto['id'] ?? ''),
                    'codigo_barras' => (string) ($producto['cod_barras'] ?? ''),
                    'nombre' => (string) ($producto['nombre'] ?? ''),
                    'precio' => $precio,
                    'precio_texto' => $tienePrecio ? $this->formatear($precio, $contexto) : 'SIN PRECIO',
                    'sin_precio' => ! $tienePrecio,
                    'stock' => (float) ($producto['stock_cantidad'] ?? 0),
                ];
            }
        }

        return $productos;
    }

    /** Producto activo cuyo código interno, de barras o ID coincide exactamente. @return array<string, mixed>|null */
    public function productoPorCodigo(string $codigo, int $idListaPrecio): ?array
    {
        $encontrado = null;

        foreach ($this->productos($codigo, $idListaPrecio) as $producto) {
            $coincide = $producto['codigo_barras'] === $codigo || $producto['codigo'] === $codigo || (string) $producto['id'] === $codigo;

            if ($encontrado === null && $coincide) {
                $encontrado = $producto;
            }
        }

        return $encontrado;
    }

    /** @return array<string, mixed> */
    public function carrito(): array
    {
        $carrito = $this->payload((array) $this->container->get(ObtenerCarritoVenta::class)->ejecutar());

        return $carrito;
    }

    /** @return array{ok: bool, error: string} */
    public function agregar(int $idProducto, string $cantidad, string $descuento, ?string $precioManual, string $codigo, int $idListaPrecio): array
    {
        $resultado = $this->container->get(AgregarItemCarritoVenta::class)->ejecutar(
            $idProducto,
            (float) str_replace(',', '.', $cantidad),
            $this->decimalEntrada($descuento),
            $precioManual === null ? '' : trim($precioManual),
            $this->decimalEntrada((string) $precioManual),
            false,
            trim($codigo),
            $this->idListaPrecio($idListaPrecio)
        );

        return ['ok' => (bool) ($resultado['ok'] ?? false), 'error' => (string) ($resultado['error'] ?? '')];
    }

    /** @return array{ok: bool, error: string} */
    public function actualizar(int $idx, string $cantidad, string $precioUnit, string $descuento): array
    {
        $resultado = $this->container->get(ActualizarItemCarritoVenta::class)->ejecutar(
            $idx,
            (float) str_replace(',', '.', $cantidad),
            $this->decimalEntrada($precioUnit),
            $this->decimalEntrada($descuento)
        );

        return ['ok' => (bool) ($resultado['ok'] ?? false), 'error' => (string) ($resultado['error'] ?? '')];
    }

    public function quitar(int $idx): void
    {
        $this->container->get(QuitarItemCarritoVenta::class)->ejecutar($idx, 0);
    }

    public function vaciar(): void
    {
        $this->container->get(VaciarCarritoVenta::class)->ejecutar();
    }

    /**
     * Vista previa de la cuenta corriente con el mismo calculador que usa ConfirmarVenta.
     *
     * @param  array<string, mixed>  $condiciones
     * @return array{error: string, interes: string, total: string, cuota: string, cuotas: list<array{numero: int, vencimiento: string, monto: string}>}
     */
    public function financiacion(string $capital, array $condiciones, int $cuotasMaximas): array
    {
        $contexto = $this->contexto();
        $cantidad = (int) ($condiciones['cc_cuotas'] ?? 0);
        $porcentaje = trim(str_replace(',', '.', (string) ($condiciones['cc_interes'] ?? '0')));
        $inicio = (string) ($condiciones['cc_fecha_inicio'] ?? '');
        $modalidad = (string) ($condiciones['cc_modalidad_vencimiento'] ?? 'INTERVALO');
        $intervalo = (int) ($condiciones['cc_intervalo_cantidad'] ?? 0);
        $unidad = (string) ($condiciones['cc_intervalo_unidad'] ?? 'MESES');
        $diaFijo = (int) ($condiciones['cc_dia_fijo'] ?? 0);
        $error = match (true) {
            $cantidad < 1 => 'La cantidad de cuotas debe ser mayor o igual a 1.',
            $cantidad > $cuotasMaximas => 'La cantidad de cuotas supera el máximo permitido.',
            ! is_numeric($porcentaje) || (float) $porcentaje < 0 => 'El porcentaje de interés no puede ser negativo.',
            preg_match('/^\d{4}-\d{2}-\d{2}$/', $inicio) !== 1 => 'Ingresá el primer vencimiento.',
            $modalidad === 'INTERVALO' && $intervalo < 1 => 'El intervalo entre vencimientos debe ser mayor o igual a 1.',
            $modalidad === 'DIA_FIJO' && ($diaFijo < 1 || $diaFijo > 31) => 'El día fijo debe estar entre 1 y 31.',
            default => '',
        };
        $vista = ['error' => $error, 'interes' => $this->formatear('0', $contexto), 'total' => $this->formatear($capital, $contexto), 'cuota' => $this->formatear('0', $contexto), 'cuotas' => []];

        if ($error === '') {
            try {
                $calculo = (new CalculadoraFinanciacionVenta($this->container->get(CalculadoraImportesVenta::class)))->calcular(
                    $capital,
                    $cantidad,
                    $inicio,
                    (string) ($condiciones['cc_tipo_interes'] ?? 'TOTAL') === 'MENSUAL' ? TipoInteresVenta::MENSUAL : TipoInteresVenta::TOTAL,
                    $porcentaje,
                    $modalidad,
                    max(1, $intervalo),
                    $unidad,
                    $diaFijo > 0 ? $diaFijo : null,
                    $contexto->decimales()
                );
                $vista['interes'] = $this->formatear($calculo['interes'], $contexto);
                $vista['total'] = $this->formatear($calculo['total'], $contexto);
                $vista['cuota'] = $this->formatear((string) ($calculo['cuotas'][0]['monto'] ?? '0'), $contexto);

                foreach ($calculo['cuotas'] as $cuota) {
                    $vista['cuotas'][] = [
                        'numero' => $cuota['numero'],
                        'vencimiento' => date('d/m/Y', (int) strtotime($cuota['vencimiento'])),
                        'monto' => $this->formatear($cuota['monto'], $contexto),
                    ];
                }
            } catch (Throwable) {
                $vista['error'] = 'Revisá los datos de la financiación.';
            }
        }

        return $vista;
    }

    /**
     * Confirma la venta (o el presupuesto, tipo 99) con el carrito de la sesión, igual que antes.
     *
     * @param  array<string, mixed>  $datos
     * @return array{ok: bool, mensaje: string, tipo: string, id: int, url: string}
     */
    public function confirmar(array $datos): array
    {
        $tipoComprobante = (int) ($datos['tipo_comprobante'] ?? 97);

        if ($tipoComprobante === 99) {
            $usuario = (array) $this->container->get(ObtenerUsuarioActual::class)->ejecutar();
            $resultado = $this->container->get(CrearPresupuestoDesdeCarrito::class)->ejecutar(
                (int) ($datos['id_cliente'] ?? 1),
                (int) ($usuario['id'] ?? 0),
                [
                    'id_lista_precio' => (int) ($datos['id_lista_precio'] ?? 0),
                    'plan_pago' => (string) ($datos['plan_pago'] ?? 'CONTADO'),
                    'medio_pago' => (string) ($datos['medio_pago'] ?? 'EFECTIVO'),
                    'moneda_id' => (int) ($datos['moneda_id'] ?? 0),
                    'moneda_codigo' => strtoupper((string) ($datos['moneda_codigo'] ?? '')),
                ]
            );
            $id = (int) ($resultado['id_presupuesto'] ?? 0);
            $tipo = 'presupuesto';
            $url = $id > 0 ? route('presupuestos.ticket', ['id' => $id]) : '';
        } else {
            $resultado = $this->container->get(ConfirmarVenta::class)->ejecutar([
                'id_cliente' => (int) ($datos['id_cliente'] ?? 1),
                'id_usuario' => (int) ($datos['id_usuario'] ?? 0),
                'tipo_comprobante' => $tipoComprobante,
                'id_lista_precio' => (int) ($datos['id_lista_precio'] ?? 0),
                'plan_pago' => (string) ($datos['plan_pago'] ?? 'CONTADO'),
                'medio_pago' => (string) ($datos['medio_pago'] ?? 'EFECTIVO'),
                'tipo_tarjeta' => (string) ($datos['tipo_tarjeta'] ?? ''),
                'cuotas_tarjeta' => (int) ($datos['cuotas_tarjeta'] ?? 1),
                'imprimir_ticket' => false,
                'cc_cuotas' => (int) ($datos['cc_cuotas'] ?? 1),
                'cc_fecha_inicio' => (string) ($datos['cc_fecha_inicio'] ?? ''),
                'cc_observaciones' => trim((string) ($datos['cc_observaciones'] ?? '')),
                'cc_tipo_interes' => (string) ($datos['cc_tipo_interes'] ?? 'TOTAL'),
                'cc_interes' => $this->decimalEntrada((string) ($datos['cc_interes'] ?? '0')),
                'cc_modalidad_vencimiento' => (string) ($datos['cc_modalidad_vencimiento'] ?? 'INTERVALO'),
                'cc_intervalo_cantidad' => (int) ($datos['cc_intervalo_cantidad'] ?? 1),
                'cc_intervalo_unidad' => (string) ($datos['cc_intervalo_unidad'] ?? 'MESES'),
                'cc_dia_fijo' => $datos['cc_dia_fijo'] ?? null,
                'moneda_id' => (int) ($datos['moneda_id'] ?? 0),
                'moneda_codigo' => (string) ($datos['moneda_codigo'] ?? ''),
            ]);
            $id = (int) ($resultado['id_venta'] ?? 0);
            $tipo = 'ticket';
            $url = $id > 0 ? route('ventas.imprimir', ['id' => $id]) . '?auto_print=1' : '';
        }

        $ok = ($resultado['ok'] ?? false) === true;
        $error = trim((string) ($resultado['error'] ?? '')) !== '' ? (string) $resultado['error'] : (string) ($resultado['mensaje'] ?? '');

        return [
            'ok' => $ok,
            'mensaje' => $ok ? 'Operación guardada correctamente.' : ($error !== '' ? $error : 'No se pudo completar la operación.'),
            'tipo' => $tipo,
            'id' => $id,
            'url' => $url,
        ];
    }

    /**
     * Carrito con importes calculados y formateados (misma cuenta que el controlador anterior).
     *
     * @param  array<int, array<string, mixed>>  $carrito
     * @return array<string, mixed>
     */
    private function payload(array $carrito): array
    {
        $contexto = $this->contexto();
        $decimales = $contexto->decimales();
        $calculadora = $this->container->get(CalculadoraImportesVenta::class);
        $items = [];
        $subtotal = $calculadora->redondear('0', $decimales);
        $descuento = $calculadora->redondear('0', $decimales);

        foreach ($carrito as $idx => $item) {
            $cantidad = (float) ($item['cantidad'] ?? 0);
            $precioUnit = (string) ($item['precio_unit'] ?? '0');
            $descuentoItem = (string) ($item['descuento'] ?? '0');
            $bruto = $calculadora->multiplicar((string) $cantidad, $precioUnit, $decimales);
            $subtotalItem = $calculadora->subtotal((string) $cantidad, $precioUnit, $descuentoItem, $decimales);
            $descuentoMonto = $calculadora->sumar($bruto, '-' . $subtotalItem, $decimales);
            $subtotal = $calculadora->sumar($subtotal, $bruto, $decimales);
            $descuento = $calculadora->sumar($descuento, $descuentoMonto, $decimales);
            $items[] = [
                'idx' => (int) $idx,
                'clave' => (string) ($item['clave_detalle'] ?? $idx),
                'id_producto' => (int) ($item['id_producto'] ?? 0),
                'nombre' => (string) ($item['nombre'] ?? ''),
                'cantidad' => PresentacionVisual::decimalEntrada((string) $cantidad),
                'precio_unit' => PresentacionVisual::decimalEntrada($precioUnit, max(0, $decimales)),
                'descuento' => PresentacionVisual::decimalEntrada($descuentoItem, 2),
                'subtotal_formateado' => $this->formatear($subtotalItem, $contexto),
            ];
        }

        $total = (string) $this->container->get(CalcularTotalCarritoVenta::class)->ejecutar($carrito, $decimales);
        $payload = [
            'items' => $items,
            'subtotal_formateado' => $this->formatear($subtotal, $contexto),
            'descuento_formateado' => $this->formatear($descuento, $contexto),
            'total' => $total,
            'total_formateado' => $this->formatear($total, $contexto),
            'cantidad_items' => count($items),
        ];

        return $payload;
    }

    /** Importe formateado con la moneda principal. */
    public function importe(string $importe): string
    {
        $texto = $this->formatear($importe, $this->contexto());

        return $texto;
    }

    private function idListaPrecio(int $id): int
    {
        $idLista = $id > 0 ? $id : (int) $this->container->get(ObtenerListaPrecioPredeterminada::class)->ejecutar();

        return $idLista;
    }

    private function formatear(string $importe, ContextoMonetario $contexto): string
    {
        $texto = $this->container->get(FormateadorMoneda::class)->formatearContexto($importe, $contexto);

        return $texto;
    }

    private function decimalEntrada(string $valor): string
    {
        $normalizado = trim(str_replace(',', '.', $valor));
        $resultado = preg_match('/^\d+(?:\.\d+)?$/D', $normalizado) === 1 ? $normalizado : '0';

        return $resultado;
    }
}
