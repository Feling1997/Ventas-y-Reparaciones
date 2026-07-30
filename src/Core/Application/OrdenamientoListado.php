<?php

declare(strict_types=1);

namespace Ventas\Core\Application;

final class OrdenamientoListado
{
    /**
     * @param  array<int, string>  $columnasPermitidas
     * @return array{sort: string, direction: string}
     */
    public static function resolver(
        string $sort,
        string $direction,
        array $columnasPermitidas,
        string $sortPredeterminado,
        string $directionPredeterminada
    ): array {
        $sortNormalizado = strtolower(trim($sort));
        $directionNormalizada = strtolower(trim($direction));
        $sortValido = in_array($sortNormalizado, $columnasPermitidas, true)
            ? $sortNormalizado
            : $sortPredeterminado;
        $directionValida = in_array($directionNormalizada, ['asc', 'desc'], true)
            ? $directionNormalizada
            : $directionPredeterminada;
        $ordenamiento = [
            'sort' => $sortValido,
            'direction' => $directionValida,
        ];

        return $ordenamiento;
    }

    /**
     * @param  array<int, mixed>  $filas
     * @param  array<string, callable(mixed): mixed>  $columnas
     * @return array<int, mixed>
     */
    public static function ordenar(array $filas, array $columnas, string $sort, string $direction): array
    {
        $selector = $columnas[$sort];
        $factor = $direction === 'desc' ? -1 : 1;
        $decoradas = [];

        foreach (array_values($filas) as $indice => $fila) {
            $decoradas[] = [
                'fila' => $fila,
                'indice' => $indice,
                'valor' => $selector($fila),
            ];
        }

        usort($decoradas, static function (array $izquierda, array $derecha) use ($factor): int {
            $valorIzquierdo = $izquierda['valor'];
            $valorDerecho = $derecha['valor'];
            $comparacion = is_numeric($valorIzquierdo) && is_numeric($valorDerecho)
                ? (float) $valorIzquierdo <=> (float) $valorDerecho
                : strnatcasecmp((string) $valorIzquierdo, (string) $valorDerecho);
            $comparacion = $comparacion === 0
                ? (int) $izquierda['indice'] <=> (int) $derecha['indice']
                : $comparacion * $factor;

            return $comparacion;
        });

        $ordenadas = array_map(
            static fn (array $decorada): mixed => $decorada['fila'],
            $decoradas
        );

        return $ordenadas;
    }
}
