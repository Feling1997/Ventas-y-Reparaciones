<?php

declare(strict_types=1);

namespace Ventas\Core\Domain\Servicios;

final class PresentacionVisual
{
    public static function decimal(string|int|float|null $valor, int $maximoDecimales = 3): string
    {
        $resultado = self::normalizarDecimal($valor, $maximoDecimales, ',');

        return $resultado;
    }

    public static function decimalEntrada(string|int|float|null $valor, int $maximoDecimales = 3): string
    {
        $resultado = self::normalizarDecimal($valor, $maximoDecimales, '.');

        return $resultado;
    }

    public static function identificador(string|int|null $id): string
    {
        $texto = trim((string) $id);
        $resultado = $texto !== '' ? 'Nº '.$texto : '—';

        return $resultado;
    }

    public static function unidad(?string $unidad): string
    {
        $texto = trim((string) $unidad);
        $resultado = $texto;

        if ($texto !== '') {
            $resultado = mb_strtoupper(mb_substr($texto, 0, 1), 'UTF-8').mb_substr($texto, 1);
        }

        return $resultado;
    }

    public static function documento(?string $tipo, ?string $numero): string
    {
        $tipoLimpio = mb_strtoupper(trim((string) $tipo), 'UTF-8');
        $numeroLimpio = trim((string) $numero);
        $etiqueta = $tipoLimpio !== '' ? $tipoLimpio : 'DOCUMENTO';
        $resultado = $numeroLimpio !== '' ? $etiqueta.': '.$numeroLimpio : '';

        return $resultado;
    }

    public static function referenciasComerciales(?string $texto): string
    {
        $resultado = str_replace(
            ['Venta #', 'venta #', 'Presupuesto #', 'presupuesto #', 'Recibo #', 'recibo #'],
            ['Venta Nº ', 'venta Nº ', 'Presupuesto Nº ', 'presupuesto Nº ', 'Recibo Nº ', 'recibo Nº '],
            (string) $texto
        );

        return $resultado;
    }

    private static function normalizarDecimal(
        string|int|float|null $valor,
        int $maximoDecimales,
        string $separadorDecimal
    ): string {
        $texto = trim((string) ($valor ?? ''));
        $textoNormalizado = str_replace(',', '.', $texto);
        $resultado = $texto;

        if (preg_match('/^-?\d+(?:\.\d+)?$/D', $textoNormalizado) === 1) {
            $partes = explode('.', $textoNormalizado, 2);
            $entero = $partes[0];
            $decimales = substr((string) ($partes[1] ?? ''), 0, max(0, $maximoDecimales));
            $decimales = rtrim($decimales, '0');
            $resultado = $entero.($decimales !== '' ? $separadorDecimal.$decimales : '');
        }

        return $resultado;
    }
}
