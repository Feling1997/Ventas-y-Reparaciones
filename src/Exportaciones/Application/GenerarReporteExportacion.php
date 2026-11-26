<?php

declare(strict_types=1);

namespace Ventas\Exportaciones\Application;

use InvalidArgumentException;
use Ventas\Exportaciones\Domain\Repositorios\ReporteExportacionRepository;

final class GenerarReporteExportacion
{
    public function __construct(
        private readonly ReporteExportacionRepository $repository,
        private readonly PrepararPresentacionMonetariaReporte $prepararPresentacionMonetaria
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function catalogo(): array
    {
        $catalogo = [
            [
                'titulo' => 'Productos',
                'icono' => 'bi-box-seam',
                'reportes' => [
                    ['id' => 'catalogo-comercial', 'titulo' => 'Catálogo comercial', 'icono' => 'bi-journal-richtext'],
                    ['id' => 'lista-precios', 'titulo' => 'Lista de precios', 'icono' => 'bi-tags'],
                    ['id' => 'productos-completos', 'titulo' => 'Productos completos', 'icono' => 'bi-list-check'],
                    ['id' => 'productos-sin-stock', 'titulo' => 'Productos sin stock', 'icono' => 'bi-dash-circle'],
                    ['id' => 'productos-con-stock', 'titulo' => 'Productos con stock', 'icono' => 'bi-check-circle'],
                    ['id' => 'productos-inactivos', 'titulo' => 'Productos inactivos', 'icono' => 'bi-eye-slash'],
                    ['id' => 'productos-sin-precio', 'titulo' => 'Productos sin precio', 'icono' => 'bi-currency-dollar'],
                    [
                        'id' => 'balanza-systel',
                        'titulo' => 'Balanza Systel',
                        'icono' => 'bi-filetype-csv',
                        'salida' => 'systel',
                    ],
                ],
            ],
            [
                'titulo' => 'Stock',
                'icono' => 'bi-boxes',
                'reportes' => [
                    ['id' => 'inventario-completo', 'titulo' => 'Inventario completo', 'icono' => 'bi-archive'],
                    ['id' => 'stock-valorizado', 'titulo' => 'Stock valorizado', 'icono' => 'bi-cash-stack'],
                    ['id' => 'stock-bajo-minimo', 'titulo' => 'Productos bajo mínimo', 'icono' => 'bi-exclamation-triangle'],
                    ['id' => 'movimientos-stock', 'titulo' => 'Movimientos de stock', 'icono' => 'bi-arrow-left-right'],
                    ['id' => 'hoja-pedidos', 'titulo' => 'Hoja de pedidos', 'icono' => 'bi-clipboard-check'],
                ],
            ],
            [
                'titulo' => 'Clientes',
                'icono' => 'bi-people',
                'reportes' => [
                    ['id' => 'clientes', 'titulo' => 'Clientes', 'icono' => 'bi-person-lines-fill'],
                    ['id' => 'clientes-con-deuda', 'titulo' => 'Clientes con deuda', 'icono' => 'bi-wallet2'],
                    ['id' => 'clientes-sin-compras', 'titulo' => 'Clientes sin compras', 'icono' => 'bi-bag-x'],
                    ['id' => 'todos-clientes', 'titulo' => 'Todos los clientes', 'icono' => 'bi-people-fill'],
                ],
            ],
            [
                'titulo' => 'Cuentas Corrientes',
                'icono' => 'bi-receipt',
                'reportes' => [
                    ['id' => 'cuentas-vencidas', 'titulo' => 'Cuentas vencidas', 'icono' => 'bi-calendar-x'],
                    ['id' => 'proximos-vencimientos', 'titulo' => 'Próximos vencimientos', 'icono' => 'bi-calendar-event'],
                    ['id' => 'saldos-pendientes', 'titulo' => 'Saldos pendientes', 'icono' => 'bi-hourglass-split'],
                    ['id' => 'saldos-a-favor', 'titulo' => 'Saldos a favor', 'icono' => 'bi-piggy-bank'],
                    ['id' => 'cobros-realizados', 'titulo' => 'Cobros realizados', 'icono' => 'bi-cash-coin'],
                ],
            ],
            [
                'titulo' => 'Ventas',
                'icono' => 'bi-cart-check',
                'reportes' => [
                    ['id' => 'ventas-periodo', 'titulo' => 'Ventas por período', 'icono' => 'bi-calendar-range'],
                    ['id' => 'ventas-cliente', 'titulo' => 'Ventas por cliente', 'icono' => 'bi-person-badge'],
                    ['id' => 'ventas-producto', 'titulo' => 'Ventas por producto', 'icono' => 'bi-box'],
                    ['id' => 'ventas-anuladas', 'titulo' => 'Ventas anuladas', 'icono' => 'bi-x-circle'],
                    ['id' => 'ventas-forma-pago', 'titulo' => 'Ventas por forma de pago', 'icono' => 'bi-credit-card'],
                    ['id' => 'productos-mas-vendidos', 'titulo' => 'Productos más vendidos', 'icono' => 'bi-graph-up-arrow'],
                ],
            ],
        ];

        return $catalogo;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function ejecutar(string $reporte, array $filtros): array
    {
        $definiciones = $this->definiciones();
        $definicion = $definiciones[$reporte] ?? null;

        if (! is_array($definicion)) {
            throw new InvalidArgumentException('El reporte solicitado no existe.');
        }

        $filtrosNormalizados = $this->normalizarFiltros($filtros);
        $filas = $this->repository->obtener($reporte, $filtrosNormalizados);
        $presentacion = $this->prepararPresentacionMonetaria->ejecutar(
            $reporte,
            $filas,
            $definicion['columnas']
        );
        $columnas = $this->agregarColumnaMonedaSiCorresponde(
            $definicion['columnas'],
            $presentacion['totales_monetarios']
        );
        $resultado = [
            'id' => $reporte,
            'titulo' => $definicion['titulo'],
            'columnas' => $columnas,
            'filas' => $presentacion['filas'],
            'totales' => $presentacion['totales'],
            'totales_monetarios' => $presentacion['totales_monetarios'],
            'filtros' => $filtrosNormalizados,
            'nota' => (string) ($definicion['nota'] ?? ''),
        ];

        return $resultado;
    }

    /**
     * @param array<int, array<string, mixed>> $columnas
     * @param array<int, array<string, mixed>> $totalesMonetarios
     * @return array<int, array<string, mixed>>
     */
    private function agregarColumnaMonedaSiCorresponde(array $columnas, array $totalesMonetarios): array
    {
        $claves = array_column($columnas, 'clave');
        $requiereMoneda = count($totalesMonetarios) > 1 && ! in_array('moneda', $claves, true);

        if ($requiereMoneda) {
            $columnas[] = ['clave' => 'moneda', 'etiqueta' => 'Moneda', 'tipo' => 'texto'];
        }

        return $columnas;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function definiciones(): array
    {
        $productoBase = [
            ['clave' => 'codigo', 'etiqueta' => 'Código', 'tipo' => 'texto'],
            ['clave' => 'producto', 'etiqueta' => 'Producto', 'tipo' => 'texto'],
            ['clave' => 'rubro', 'etiqueta' => 'Rubro', 'tipo' => 'texto'],
            ['clave' => 'marca', 'etiqueta' => 'Marca', 'tipo' => 'texto'],
            ['clave' => 'unidad', 'etiqueta' => 'Unidad', 'tipo' => 'texto'],
            ['clave' => 'stock_actual', 'etiqueta' => 'Stock actual', 'tipo' => 'numero'],
            ['clave' => 'precio', 'etiqueta' => 'Precio', 'tipo' => 'moneda', 'total' => false],
            ['clave' => 'estado', 'etiqueta' => 'Estado', 'tipo' => 'estado'],
        ];
        $clienteBase = [
            ['clave' => 'cliente', 'etiqueta' => 'Cliente', 'tipo' => 'texto'],
            ['clave' => 'documento', 'etiqueta' => 'Documento', 'tipo' => 'texto'],
            ['clave' => 'telefono', 'etiqueta' => 'Teléfono', 'tipo' => 'texto'],
            ['clave' => 'email', 'etiqueta' => 'Email', 'tipo' => 'texto'],
            ['clave' => 'direccion', 'etiqueta' => 'Dirección', 'tipo' => 'texto'],
            ['clave' => 'estado', 'etiqueta' => 'Estado', 'tipo' => 'estado'],
        ];
        $definiciones = [
            'catalogo-comercial' => [
                'titulo' => 'Catálogo comercial',
                'columnas' => [
                    ['clave' => 'codigo', 'etiqueta' => 'Código', 'tipo' => 'texto'],
                    ['clave' => 'producto', 'etiqueta' => 'Producto', 'tipo' => 'texto'],
                    ['clave' => 'unidad', 'etiqueta' => 'Unidad', 'tipo' => 'texto'],
                    ['clave' => 'precio', 'etiqueta' => 'Precio público', 'tipo' => 'moneda'],
                ],
            ],
            'lista-precios' => [
                'titulo' => 'Lista de precios',
                'columnas' => [
                    ['clave' => 'lista', 'etiqueta' => 'Lista', 'tipo' => 'texto'],
                    ['clave' => 'codigo', 'etiqueta' => 'Código', 'tipo' => 'texto'],
                    ['clave' => 'producto', 'etiqueta' => 'Producto', 'tipo' => 'texto'],
                    ['clave' => 'unidad', 'etiqueta' => 'Unidad', 'tipo' => 'texto'],
                    ['clave' => 'precio', 'etiqueta' => 'Precio', 'tipo' => 'moneda'],
                ],
            ],
            'productos-completos' => ['titulo' => 'Productos completos', 'columnas' => $productoBase],
            'productos-sin-stock' => ['titulo' => 'Productos sin stock', 'columnas' => $productoBase],
            'productos-con-stock' => ['titulo' => 'Productos con stock', 'columnas' => $productoBase],
            'productos-inactivos' => ['titulo' => 'Productos inactivos', 'columnas' => $productoBase],
            'productos-sin-precio' => ['titulo' => 'Productos sin precio', 'columnas' => $productoBase],
            'inventario-completo' => [
                'titulo' => 'Inventario completo',
                'columnas' => [
                    ['clave' => 'stock', 'etiqueta' => 'Stock', 'tipo' => 'texto'],
                    ['clave' => 'unidad', 'etiqueta' => 'Unidad', 'tipo' => 'texto'],
                    ['clave' => 'cantidad', 'etiqueta' => 'Cantidad actual', 'tipo' => 'numero'],
                    ['clave' => 'minimo', 'etiqueta' => 'Stock mínimo', 'tipo' => 'numero'],
                    ['clave' => 'maximo', 'etiqueta' => 'Stock máximo', 'tipo' => 'numero'],
                    ['clave' => 'estado', 'etiqueta' => 'Estado', 'tipo' => 'estado'],
                ],
            ],
            'stock-valorizado' => [
                'titulo' => 'Stock valorizado',
                'columnas' => [
                    ['clave' => 'moneda', 'etiqueta' => 'Moneda', 'tipo' => 'texto'],
                    ['clave' => 'valor_total', 'etiqueta' => 'Costo total del inventario', 'tipo' => 'moneda'],
                ],
                'nota' => 'El reporte muestra únicamente el costo total del inventario, sin costos individuales ni márgenes.',
            ],
            'stock-bajo-minimo' => [
                'titulo' => 'Productos bajo mínimo',
                'columnas' => [
                    ['clave' => 'stock', 'etiqueta' => 'Producto', 'tipo' => 'texto'],
                    ['clave' => 'unidad', 'etiqueta' => 'Unidad', 'tipo' => 'texto'],
                    ['clave' => 'actual', 'etiqueta' => 'Stock actual', 'tipo' => 'numero'],
                    ['clave' => 'minimo', 'etiqueta' => 'Stock mínimo', 'tipo' => 'numero'],
                    ['clave' => 'faltante', 'etiqueta' => 'Faltante', 'tipo' => 'numero', 'total' => true],
                ],
            ],
            'movimientos-stock' => [
                'titulo' => 'Movimientos de stock',
                'columnas' => [
                    ['clave' => 'fecha', 'etiqueta' => 'Fecha', 'tipo' => 'fecha_hora'],
                    ['clave' => 'stock', 'etiqueta' => 'Stock', 'tipo' => 'texto'],
                    ['clave' => 'anterior', 'etiqueta' => 'Stock anterior', 'tipo' => 'numero'],
                    ['clave' => 'ajuste', 'etiqueta' => 'Ajuste', 'tipo' => 'numero', 'total' => true],
                    ['clave' => 'final', 'etiqueta' => 'Stock final', 'tipo' => 'numero'],
                    ['clave' => 'motivo', 'etiqueta' => 'Motivo', 'tipo' => 'texto'],
                ],
            ],
            'hoja-pedidos' => [
                'titulo' => 'Hoja de pedidos',
                'columnas' => [
                    ['clave' => 'producto', 'etiqueta' => 'Producto', 'tipo' => 'texto'],
                    ['clave' => 'unidad', 'etiqueta' => 'Unidad', 'tipo' => 'texto'],
                    ['clave' => 'actual', 'etiqueta' => 'Stock actual', 'tipo' => 'numero'],
                    ['clave' => 'minimo', 'etiqueta' => 'Stock mínimo', 'tipo' => 'numero'],
                    ['clave' => 'maximo', 'etiqueta' => 'Stock máximo', 'tipo' => 'numero'],
                    ['clave' => 'sugerido', 'etiqueta' => 'Cantidad sugerida', 'tipo' => 'numero', 'total' => true],
                ],
            ],
            'clientes' => ['titulo' => 'Clientes activos', 'columnas' => $clienteBase],
            'clientes-con-deuda' => [
                'titulo' => 'Clientes con deuda',
                'columnas' => [
                    ['clave' => 'cliente', 'etiqueta' => 'Cliente', 'tipo' => 'texto'],
                    ['clave' => 'documento', 'etiqueta' => 'Documento', 'tipo' => 'texto'],
                    ['clave' => 'telefono', 'etiqueta' => 'Teléfono', 'tipo' => 'texto'],
                    ['clave' => 'saldo', 'etiqueta' => 'Saldo pendiente', 'tipo' => 'moneda', 'total' => true],
                ],
            ],
            'clientes-sin-compras' => ['titulo' => 'Clientes sin compras', 'columnas' => $clienteBase],
            'todos-clientes' => ['titulo' => 'Todos los clientes', 'columnas' => $clienteBase],
            'cuentas-vencidas' => [
                'titulo' => 'Cuentas vencidas',
                'columnas' => $this->columnasCuotas(),
            ],
            'proximos-vencimientos' => [
                'titulo' => 'Próximos vencimientos',
                'columnas' => $this->columnasCuotas(),
                'nota' => 'Incluye vencimientos de los próximos 30 días.',
            ],
            'saldos-pendientes' => [
                'titulo' => 'Saldos pendientes',
                'columnas' => [
                    ['clave' => 'cliente', 'etiqueta' => 'Cliente', 'tipo' => 'texto'],
                    ['clave' => 'concepto', 'etiqueta' => 'Concepto', 'tipo' => 'texto'],
                    ['clave' => 'comprobante', 'etiqueta' => 'Comprobante', 'tipo' => 'texto'],
                    ['clave' => 'fecha', 'etiqueta' => 'Fecha', 'tipo' => 'fecha'],
                    ['clave' => 'saldo', 'etiqueta' => 'Saldo pendiente', 'tipo' => 'moneda', 'total' => true],
                ],
            ],
            'saldos-a-favor' => [
                'titulo' => 'Saldos a favor',
                'columnas' => [
                    ['clave' => 'cliente', 'etiqueta' => 'Cliente', 'tipo' => 'texto'],
                    ['clave' => 'saldo', 'etiqueta' => 'Saldo a favor', 'tipo' => 'moneda', 'total' => true],
                ],
            ],
            'cobros-realizados' => [
                'titulo' => 'Cobros realizados',
                'columnas' => [
                    ['clave' => 'fecha', 'etiqueta' => 'Fecha', 'tipo' => 'fecha_hora'],
                    ['clave' => 'recibo', 'etiqueta' => 'Recibo', 'tipo' => 'texto'],
                    ['clave' => 'cliente', 'etiqueta' => 'Cliente', 'tipo' => 'texto'],
                    ['clave' => 'forma_pago', 'etiqueta' => 'Forma de pago', 'tipo' => 'texto'],
                    ['clave' => 'importe', 'etiqueta' => 'Importe', 'tipo' => 'moneda', 'total' => true],
                    ['clave' => 'observacion', 'etiqueta' => 'Observación', 'tipo' => 'texto'],
                ],
            ],
            'ventas-periodo' => [
                'titulo' => 'Ventas por período',
                'columnas' => $this->columnasVentas(),
            ],
            'ventas-cliente' => [
                'titulo' => 'Ventas por cliente',
                'columnas' => [
                    ['clave' => 'cliente', 'etiqueta' => 'Cliente', 'tipo' => 'texto'],
                    ['clave' => 'ventas', 'etiqueta' => 'Cantidad de ventas', 'tipo' => 'entero', 'total' => true],
                    ['clave' => 'total', 'etiqueta' => 'Total vendido', 'tipo' => 'moneda', 'total' => true],
                ],
            ],
            'ventas-producto' => [
                'titulo' => 'Ventas por producto',
                'columnas' => [
                    ['clave' => 'codigo', 'etiqueta' => 'Código', 'tipo' => 'texto'],
                    ['clave' => 'producto', 'etiqueta' => 'Producto', 'tipo' => 'texto'],
                    ['clave' => 'cantidad', 'etiqueta' => 'Cantidad vendida', 'tipo' => 'numero', 'total' => true],
                    ['clave' => 'total', 'etiqueta' => 'Total vendido', 'tipo' => 'moneda', 'total' => true],
                ],
            ],
            'ventas-anuladas' => [
                'titulo' => 'Ventas anuladas',
                'columnas' => $this->columnasVentas(),
                'nota' => 'No existen ventas anuladas registradas con el esquema actual.',
            ],
            'ventas-forma-pago' => [
                'titulo' => 'Ventas por forma de pago',
                'columnas' => [
                    ['clave' => 'forma_pago', 'etiqueta' => 'Forma de pago', 'tipo' => 'texto'],
                    ['clave' => 'ventas', 'etiqueta' => 'Cantidad de ventas', 'tipo' => 'entero', 'total' => true],
                    ['clave' => 'total', 'etiqueta' => 'Total vendido', 'tipo' => 'moneda', 'total' => true],
                ],
            ],
            'productos-mas-vendidos' => [
                'titulo' => 'Productos más vendidos',
                'columnas' => [
                    ['clave' => 'posicion', 'etiqueta' => 'Posición', 'tipo' => 'entero'],
                    ['clave' => 'codigo', 'etiqueta' => 'Código', 'tipo' => 'texto'],
                    ['clave' => 'producto', 'etiqueta' => 'Producto', 'tipo' => 'texto'],
                    ['clave' => 'cantidad', 'etiqueta' => 'Cantidad vendida', 'tipo' => 'numero', 'total' => true],
                ],
            ],
        ];

        return $definiciones;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function columnasCuotas(): array
    {
        $columnas = [
            ['clave' => 'cliente', 'etiqueta' => 'Cliente', 'tipo' => 'texto'],
            ['clave' => 'concepto', 'etiqueta' => 'Concepto', 'tipo' => 'texto'],
            ['clave' => 'comprobante', 'etiqueta' => 'Comprobante', 'tipo' => 'texto'],
            ['clave' => 'vencimiento', 'etiqueta' => 'Vencimiento', 'tipo' => 'fecha'],
            ['clave' => 'importe', 'etiqueta' => 'Importe pendiente', 'tipo' => 'moneda', 'total' => true],
        ];

        return $columnas;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function columnasVentas(): array
    {
        $columnas = [
            ['clave' => 'fecha', 'etiqueta' => 'Fecha', 'tipo' => 'fecha_hora'],
            ['clave' => 'comprobante', 'etiqueta' => 'Comprobante', 'tipo' => 'texto'],
            ['clave' => 'cliente', 'etiqueta' => 'Cliente', 'tipo' => 'texto'],
            ['clave' => 'plan', 'etiqueta' => 'Plan', 'tipo' => 'texto'],
            ['clave' => 'forma_pago', 'etiqueta' => 'Forma de pago', 'tipo' => 'texto'],
            ['clave' => 'total', 'etiqueta' => 'Total', 'tipo' => 'moneda', 'total' => true],
        ];

        return $columnas;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    private function normalizarFiltros(array $filtros): array
    {
        $desde = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($filtros['desde'] ?? ''))
            ? (string) $filtros['desde']
            : date('Y-m-01');
        $hasta = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($filtros['hasta'] ?? ''))
            ? (string) $filtros['hasta']
            : date('Y-m-d');
        $tipoListaPrecio = (string) ($filtros['tipo_lista_precio'] ?? 'todas');
        $normalizados = [
            'desde' => $desde,
            'hasta' => $hasta,
            'cliente' => mb_substr(trim((string) ($filtros['cliente'] ?? '')), 0, 120),
            'producto' => mb_substr(trim((string) ($filtros['producto'] ?? '')), 0, 120),
            'tipo_lista_precio' => in_array($tipoListaPrecio, ['publica', 'mayorista', 'todas'], true)
                ? $tipoListaPrecio
                : 'todas',
        ];

        if ($normalizados['desde'] > $normalizados['hasta']) {
            $temporal = $normalizados['desde'];
            $normalizados['desde'] = $normalizados['hasta'];
            $normalizados['hasta'] = $temporal;
        }

        return $normalizados;
    }

}
