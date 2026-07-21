<?php

declare(strict_types=1);

namespace Ventas\Clientes\Domain\Servicios;

use InvalidArgumentException;

final class DocumentoCliente
{
    public static function normalizar(string $numero): string
    {
        $normalizado = preg_replace('/\D+/', '', trim($numero)) ?? '';

        return $normalizado;
    }

    public static function validar(string $tipo, ?string $numero, bool $permiteVacio = false): void
    {
        $tipoNormalizado = strtoupper(trim($tipo));
        $numeroNormalizado = self::normalizar((string) $numero);

        if (! in_array($tipoNormalizado, ['DNI', 'CUIT'], true)) {
            throw new InvalidArgumentException('El tipo de documento debe ser DNI o CUIT.');
        }

        if ($numeroNormalizado === '' && ! $permiteVacio) {
            throw new InvalidArgumentException('El número de documento es obligatorio.');
        }

        if ($numeroNormalizado !== '' && $tipoNormalizado === 'DNI' && preg_match('/^\d{7,8}$/', $numeroNormalizado) !== 1) {
            throw new InvalidArgumentException('El DNI debe tener 7 u 8 dígitos.');
        }

        if ($numeroNormalizado !== '' && $tipoNormalizado === 'CUIT' && preg_match('/^\d{11}$/', $numeroNormalizado) !== 1) {
            throw new InvalidArgumentException('El CUIT debe tener 11 dígitos.');
        }
    }
}
