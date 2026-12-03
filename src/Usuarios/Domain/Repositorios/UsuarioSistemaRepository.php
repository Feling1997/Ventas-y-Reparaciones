<?php

declare(strict_types=1);

namespace Ventas\Usuarios\Domain\Repositorios;

/**
 * Contrato de Usuarios para obtener (y crear si falta) la cuenta «sistema»
 * que firma las operaciones sin usuario (ARQ-005).
 */
interface UsuarioSistemaRepository
{
    public function idUsuarioSistema(): int;
}
