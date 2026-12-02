<?php

declare(strict_types=1);

namespace Ventas\Backups\Domain\Repositorios;

/**
 * ARQ-004: comprueba que la carpeta de backups sea local, exclusiva y con permiso de escritura.
 */
interface DirectorioBackups
{
    /** @return array{ruta: string, espacio: int|null} */
    public function validar(string $ruta, bool $crear = false): array;
}
