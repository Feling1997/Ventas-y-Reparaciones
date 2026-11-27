<?php

declare(strict_types=1);

namespace Ventas\Usuarios\Domain\Entidades;

/**
 * Datos de un usuario que se necesitan para iniciar sesión.
 * Conserva el formato de sesión histórico: rol ADMIN o VENDEDOR y permisos por módulo.
 */
final class CredencialesUsuario
{
    public function __construct(
        private readonly int $id,
        private readonly string $usuario,
        private readonly ?string $claveHash,
        private readonly string $rol,
        private readonly bool $activo,
        private readonly PermisosUsuario $permisos
    ) {
    }

    public function id(): int
    {
        return $this->id;
    }

    public function usuario(): string
    {
        return $this->usuario;
    }

    public function claveHash(): ?string
    {
        return $this->claveHash;
    }

    public function rol(): string
    {
        return $this->rol;
    }

    public function activo(): bool
    {
        return $this->activo;
    }

    public function permisos(): PermisosUsuario
    {
        return $this->permisos;
    }
}
