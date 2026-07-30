<?php

declare(strict_types=1);

namespace Ventas\Ventas\Application;

use Ventas\Core\Application\OrdenamientoListado;
use Ventas\Ventas\Domain\Repositorios\VentaRepository;

final class ConsultarVentas
{
    private const POR_PAGINA = 10;

    private const COLUMNAS_ORDENABLES = [
        'id',
        'fecha',
        'comprobante',
        'cliente',
        'plan',
        'forma_pago',
        'total',
    ];

    public function __construct(private readonly VentaRepository $ventaRepository) {}

    /**
     * @param  array<string, mixed>  $filtros
     * @return array{items: array<int, array<string, mixed>>, total: int, pagina: int, por_pagina: int, sort: string, direction: string}
     */
    public function ejecutar(array $filtros): array
    {
        $pagina = max(1, (int) ($filtros['pagina'] ?? 1));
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
            self::POR_PAGINA,
            ($pagina - 1) * self::POR_PAGINA
        );
        $resultado['pagina'] = $pagina;
        $resultado['por_pagina'] = self::POR_PAGINA;
        $resultado['sort'] = $sort;
        $resultado['direction'] = $direction;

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
