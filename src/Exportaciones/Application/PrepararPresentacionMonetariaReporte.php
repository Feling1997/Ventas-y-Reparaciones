<?php

declare(strict_types=1);

namespace Ventas\Exportaciones\Application;

use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Application\ObtenerContextoMonedaPrincipal;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;

final class PrepararPresentacionMonetariaReporte
{
    private const ESCALA_CALCULO = 30;

    /** @var string[] */
    private const REPORTES_HISTORICOS = [
        'clientes-con-deuda',
        'cuentas-vencidas',
        'proximos-vencimientos',
        'saldos-pendientes',
        'saldos-a-favor',
        'cobros-realizados',
        'ventas-periodo',
        'ventas-cliente',
        'ventas-producto',
        'ventas-anuladas',
        'ventas-forma-pago',
    ];

    public function __construct(
        private readonly ObtenerContextoMonedaPrincipal $obtenerContextoPrincipal,
        private readonly FormateadorMoneda $formateadorMoneda
    ) {
    }

    /**
     * @param  array<int, array<string, mixed>>  $filas
     * @param  array<int, array<string, mixed>>  $columnas
     * @return array{filas: array<int, array<string, mixed>>, totales: array<string, string>, totales_monetarios: array<int, array<string, mixed>>}
     */
    public function ejecutar(string $reporte, array $filas, array $columnas): array
    {
        $contextoPrincipal = $this->obtenerContextoPrincipal->ejecutar();
        $columnasMonetarias = $this->columnasPorTipo($columnas, 'moneda');
        $columnasTotalizables = $this->columnasTotalizables($columnas);
        $filasPreparadas = [];
        $totales = [];
        $totalesMonetarios = [];

        foreach ($filas as $fila) {
            $contexto = $this->contextoFila($reporte, $fila, $contextoPrincipal);
            $preparada = $fila;
            $preparada['contexto_monetario'] = $contexto->aDatosPersistencia();
            $preparada['moneda'] = $contexto->codigo();

            foreach ($columnasMonetarias as $clave) {
                $importe = $this->importeNormalizado($fila[$clave] ?? '0');
                $preparada[$clave] = $importe;
                $preparada[$clave.'_formateado'] = $this->formateadorMoneda->formatearContexto($importe, $contexto);
            }

            $filasPreparadas[] = $preparada;
            $this->acumularTotales(
                $totales,
                $totalesMonetarios,
                $fila,
                $columnasTotalizables,
                $columnasMonetarias,
                $contexto
            );
        }

        $totalesMonetariosPreparados = $this->formatearTotalesMonetarios($totalesMonetarios);
        $resultado = [
            'filas' => $filasPreparadas,
            'totales' => $totales,
            'totales_monetarios' => $totalesMonetariosPreparados,
        ];

        return $resultado;
    }

    /** @param array<int, array<string, mixed>> $columnas
     * @return string[]
     */
    private function columnasPorTipo(array $columnas, string $tipo): array
    {
        $claves = [];

        foreach ($columnas as $columna) {
            if ((string) ($columna['tipo'] ?? '') === $tipo) {
                $claves[] = (string) ($columna['clave'] ?? '');
            }
        }

        return $claves;
    }

    /** @param array<int, array<string, mixed>> $columnas
     * @return string[]
     */
    private function columnasTotalizables(array $columnas): array
    {
        $claves = [];

        foreach ($columnas as $columna) {
            if (($columna['total'] ?? false) === true) {
                $claves[] = (string) ($columna['clave'] ?? '');
            }
        }

        return $claves;
    }

    /** @param array<string, mixed> $fila */
    private function contextoFila(
        string $reporte,
        array $fila,
        ContextoMonetario $contextoPrincipal
    ): ContextoMonetario {
        $contexto = in_array($reporte, self::REPORTES_HISTORICOS, true)
            ? ContextoMonetario::desdeDatosPersistidos($fila)
            : $contextoPrincipal;

        return $contexto;
    }

    /**
     * @param array<string, string> $totales
     * @param array<string, array{contexto: ContextoMonetario, valores: array<string, string>}> $totalesMonetarios
     * @param array<string, mixed> $fila
     * @param string[] $columnasTotalizables
     * @param string[] $columnasMonetarias
     */
    private function acumularTotales(
        array &$totales,
        array &$totalesMonetarios,
        array $fila,
        array $columnasTotalizables,
        array $columnasMonetarias,
        ContextoMonetario $contexto
    ): void {
        foreach ($columnasTotalizables as $clave) {
            $importe = $this->importeNormalizado($fila[$clave] ?? '0');

            if (in_array($clave, $columnasMonetarias, true)) {
                $codigo = $contexto->codigo();
                $totalesMonetarios[$codigo] ??= ['contexto' => $contexto, 'valores' => []];
                $acumulado = $totalesMonetarios[$codigo]['valores'][$clave] ?? '0';
                $totalesMonetarios[$codigo]['valores'][$clave] = bcadd($acumulado, $importe, self::ESCALA_CALCULO);
            } else {
                $totales[$clave] = bcadd($totales[$clave] ?? '0', $importe, self::ESCALA_CALCULO);
            }
        }
    }

    /**
     * @param array<string, array{contexto: ContextoMonetario, valores: array<string, string>}> $totales
     * @return array<int, array<string, mixed>>
     */
    private function formatearTotalesMonetarios(array $totales): array
    {
        ksort($totales);
        $preparados = [];

        foreach ($totales as $codigo => $grupo) {
            $valoresFormateados = [];

            foreach ($grupo['valores'] as $clave => $importe) {
                $valoresFormateados[$clave] = $this->formateadorMoneda->formatearContexto(
                    $importe,
                    $grupo['contexto']
                );
            }

            $preparados[] = [
                'codigo' => $codigo,
                'contexto_monetario' => $grupo['contexto']->aDatosPersistencia(),
                'valores' => $grupo['valores'],
                'valores_formateados' => $valoresFormateados,
            ];
        }

        return $preparados;
    }

    private function importeNormalizado(mixed $valor): string
    {
        $texto = trim((string) $valor);
        $normalizado = preg_match('/^-?\d+(?:\.\d+)?$/D', $texto) === 1 ? $texto : '0';

        return $normalizado;
    }
}
