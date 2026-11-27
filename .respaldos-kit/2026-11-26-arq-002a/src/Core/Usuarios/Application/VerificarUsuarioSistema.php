<?php

declare(strict_types=1);

namespace Ventas\Core\Usuarios\Application;

use Ventas\Core\Usuarios\Domain\Repositorios\UsuarioRepository;

final class VerificarUsuarioSistema
{
    public function __construct(private readonly UsuarioRepository $usuarioRepository)
    {
    }

    public function ejecutar(int $usuarioId): bool
    {
        $usuario = $this->usuarioRepository->buscarPorId($usuarioId)
            ?? $this->usuarioRepository->buscarPorLegacyId($usuarioId);
        $datos = $usuario?->comoArray() ?? [];
        $esSistema = (bool) ($datos['es_tecnico'] ?? false);

        return $esSistema;
    }
}
