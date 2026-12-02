<?php

declare(strict_types=1);

namespace Ventas\Backups\Domain\Repositorios;

/**
 * ARQ-004: estado de las operaciones de backup (automático, manual, programador y externa) y bloqueo exclusivo.
 */
interface EstadoBackupsRepository
{
    public function directorio(): string;

    public function leer(string $clave): array;

    public function guardar(string $clave, array $datos): void;

    public function exclusivo(callable $accion): mixed;
}
