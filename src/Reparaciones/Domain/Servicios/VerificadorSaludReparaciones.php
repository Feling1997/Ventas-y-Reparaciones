<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Domain\Servicios;

/**
 * Cada verificación devuelve ['estado' => OK|WARNING|ERROR, 'mensaje' => texto].
 */
interface VerificadorSaludReparaciones
{
    /** @return array<string, string> */
    public function verificarBase(string $conexion): array;

    /** @return array<string, string> */
    public function verificarStorage(): array;

    /** @return array<string, string> */
    public function verificarCache(): array;

    /** @return array<string, string> */
    public function verificarConfiguracion(): array;

    /** @return array<string, string> */
    public function verificarMigraciones(): array;
}
