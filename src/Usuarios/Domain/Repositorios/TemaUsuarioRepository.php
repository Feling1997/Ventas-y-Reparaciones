<?php

declare(strict_types=1);

namespace Ventas\Usuarios\Domain\Repositorios;

/** Modo claro u oscuro que eligió cada usuario (UI-040). */
interface TemaUsuarioRepository
{
    public function esOscuro(int $usuarioId): bool;

    public function guardar(int $usuarioId, bool $oscuro): bool;
}
