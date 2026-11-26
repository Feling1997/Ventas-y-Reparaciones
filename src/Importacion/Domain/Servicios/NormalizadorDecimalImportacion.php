<?php

declare(strict_types=1);

namespace Ventas\Importacion\Domain\Servicios;

use InvalidArgumentException;

final class NormalizadorDecimalImportacion
{
    public function normalizar(string $valor): string
    {
        $texto = str_replace(["\u{00A0}", ' '], '', trim($valor));

        if ($texto === '' || preg_match('/^-?[0-9.,]+$/D', $texto) !== 1) {
            throw new InvalidArgumentException('El valor decimal no es válido.');
        }

        $negativo = str_starts_with($texto, '-');
        $numero = $negativo ? substr($texto, 1) : $texto;
        $tieneComa = str_contains($numero, ',');
        $tienePunto = str_contains($numero, '.');

        if ($tieneComa && $tienePunto) {
            $normalizado = $this->normalizarConDosSeparadores($numero);
        } elseif ($tieneComa || $tienePunto) {
            $separador = $tieneComa ? ',' : '.';
            $normalizado = $this->normalizarConUnSeparador($numero, $separador);
        } else {
            $normalizado = $numero;
        }

        $resultado = ($negativo ? '-' : '').$normalizado;

        if (preg_match('/^-?\d+(?:\.\d+)?$/D', $resultado) !== 1) {
            throw new InvalidArgumentException('El valor decimal no es válido.');
        }

        return $resultado;
    }

    private function normalizarConDosSeparadores(string $numero): string
    {
        $ultimaComa = strrpos($numero, ',');
        $ultimoPunto = strrpos($numero, '.');
        $separadorDecimal = $ultimaComa > $ultimoPunto ? ',' : '.';
        $separadorMiles = $separadorDecimal === ',' ? '.' : ',';
        $partes = explode($separadorDecimal, $numero);

        if (count($partes) !== 2 || $partes[1] === '' || strlen($partes[1]) > 8) {
            throw new InvalidArgumentException('El valor decimal no es válido.');
        }

        $entero = $this->normalizarMiles($partes[0], $separadorMiles);
        $resultado = $entero.'.'.$partes[1];

        return $resultado;
    }

    private function normalizarConUnSeparador(string $numero, string $separador): string
    {
        $partes = explode($separador, $numero);
        $resultado = '';

        if (count($partes) === 2) {
            $decimales = strlen($partes[1]);

            if ($partes[0] === '' || $partes[1] === '' || $decimales > 8) {
                throw new InvalidArgumentException('El valor decimal no es válido.');
            }

            if ($decimales === 3) {
                throw new InvalidArgumentException('El valor decimal es ambiguo; indique claramente miles y decimales.');
            }

            $resultado = $partes[0].'.'.$partes[1];
        } else {
            $resultado = $this->normalizarMiles($numero, $separador);
        }

        return $resultado;
    }

    private function normalizarMiles(string $numero, string $separador): string
    {
        $grupos = explode($separador, $numero);
        $valido = $grupos[0] !== '' && strlen($grupos[0]) <= 3;

        for ($indice = 1; $indice < count($grupos); $indice++) {
            $valido = $valido && strlen($grupos[$indice]) === 3;
        }

        if (! $valido) {
            throw new InvalidArgumentException('El separador de miles no es válido.');
        }

        $resultado = implode('', $grupos);

        return $resultado;
    }
}
