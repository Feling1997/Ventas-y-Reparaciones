<?php

declare(strict_types=1);

namespace Ventas\Core\Domain\Servicios;

/**
 * Regla única de los buscadores (UI-038): lo escrito tiene que estar al principio del texto o al principio
 * de una de sus palabras: «ca» encuentra «Café» y «Leche Casera», pero no «Azucar».
 * Sin distinguir mayúsculas.
 */
final class Busqueda
{
    /** Indica si el texto tiene alguna palabra que empieza con lo buscado (vacío: todo coincide). */
    public static function coincide(string $texto, string $buscado): bool
    {
        $aguja = mb_strtolower(trim($buscado));
        $pajar = ' ' . mb_strtolower($texto);
        $coincide = $aguja === '' || preg_match('/[\s\-\/\(\.,]' . preg_quote($aguja, '/') . '/u', $pajar) === 1;

        return $coincide;
    }

    /**
     * Patrón LIKE para usar con la columna precedida de un espacio: CONCAT(' ', columna) LIKE ?.
     * Así coincide al principio del texto o después de un espacio.
     */
    public static function patronSql(string $buscado): string
    {
        $patron = '% ' . trim($buscado) . '%';

        return $patron;
    }
}
