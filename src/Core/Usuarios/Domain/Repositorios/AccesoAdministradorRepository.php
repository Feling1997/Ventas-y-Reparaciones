<?php

declare(strict_types=1);

namespace Ventas\Core\Usuarios\Domain\Repositorios;

interface AccesoAdministradorRepository
{
    /**
     * Crea el usuario o restablece su clave, lo activa y le asigna el rol Administrador.
     *
     * @return array{ok: bool, creado: bool, error: string}
     */
    public function restablecer(string $usuario, string $clave): array;
}
