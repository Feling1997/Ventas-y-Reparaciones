<?php

declare(strict_types=1);

namespace Ventas\Ventas\Application;

use Ventas\Core\Application\OrdenamientoListado;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;
use Ventas\Ventas\Domain\Repositorios\VentaRepository;

final class ConsultarVentas
{
    private const POR_PAGINA = 10;

    private const POR_PAGINA_MAXIMO = 25;

    private const SIN_LIMITE = 1000000;

    private const COLUMNAS_ORDENABLES = [
        'id',
        'fecha',
        'comprobante',
        'cliente',
        'plan',
        'forma_pago',
        'total',
    ];

    public function __construct(
        private readonly VentaRepository $ventaRepository,
        private readonly FormateadorMoneda $formateadorMoneda
    ) {}

    /**
     * @param  array<string, mixed>  $filtros
     * @return array{items: array<int, array<string, mixed>>, total: int, pagina: int, por_pagina: int, sort: string, direction: string}
     */
    public function ejecutar(array $filtros): array
    {
        $pagina = max(1, (int) ($filtros['pagina'] ?? 1));
        // «todos»: la lista completa en el orden pedido, sin formatear (para ubicar una fila por letra, UI-041).
        $todos = (bool) ($filtros['todos'] ?? false);
        $porPagina = $todos ? self::SIN_LIMITE : max(1, min(self::POR_PAGINA_MAXIMO, (int) ($filtros['por_pagina'] ?? self::POR_PAGINA)));
        $ordenamiento = OrdenamientoListado::resolver(
            (string) ($filtros['sort'] ?? 'fecha'),
            (string) ($filtros['direction'] ?? 'desc'),
            self::COLUMNAS_ORDENABLES,
            'fecha',
            'desc'
        );
        $sort = $ordenamiento['sort'];
        $direction = $ordenamiento['direction'];
        $filtrosNormalizados = [
            'q' => trim((string) ($filtros['q'] ?? '')),
            'fecha_desde' => $this->fechaValida((string) ($filtros['fecha_desde'] ?? '')),
            'fecha_hasta' => $this->fechaValida((string) ($filtros['fecha_hasta'] ?? '')),
            'tipo_comprobante' => max(0, (int) ($filtros['tipo_comprobante'] ?? 0)),
            'sort' => $sort,
            'direction' => $direction,
        ];
        $resultado = $this->ventaRepository->consultar(
            $filtrosNormalizados,
            $porPagina,
            ($pagina - 1) * $porPagina
        );
        $resultado['items'] = $todos ? (array) ($resultado['items'] ?? []) : $this->formatearVentas((array) ($resultado['items'] ?? []));
        $resultado['pagina'] = $pagina;
        $resultado['por_pagina'] = $porPagina;
        $resultado['sort'] = $sort;
        $resultado['direction'] = $direction;

        return $resultado;
    }

    /** @param array<int, array<string, mixed>> $ventas */
    private function formatearVentas(array $ventas): array
    {
        $resultado = [];

        foreach ($ventas as $venta) {
            $contexto = ContextoMonetario::desdeDatosPersistidos($venta);
            $venta['total_formateado'] = $this->formateadorMoneda->formatearContexto(
                (string) ($venta['total'] ?? '0'),
                $contexto
            );
            $venta['moneda_codigo'] = $contexto->codigo();
            $resultado[] = $venta;
        }

        return $resultado;
    }

    private function fechaValida(string $fecha): string
    {
        $fecha = trim($fecha);
        $valida = '';

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) === 1) {
            $partes = array_map('intval', explode('-', $fecha));
            $valida = checkdate($partes[1], $partes[2], $partes[0]) ? $fecha : '';
        }

        return $valida;
    }
}
