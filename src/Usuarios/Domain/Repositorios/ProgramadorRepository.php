<?php

declare(strict_types=1);

namespace Ventas\Usuarios\Domain\Repositorios;

/** Marca a un usuario existente como programador (rol Técnico del sistema). */
interface ProgramadorRepository
{
    /** @return array{ok: bool, error: string} */
    public function designar(string $usuario): array;
}
