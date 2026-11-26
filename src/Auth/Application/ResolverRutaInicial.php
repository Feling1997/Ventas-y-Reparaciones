<?php

declare(strict_types=1);

namespace Ventas\Auth\Application;

use Ventas\Core\Usuarios\Application\VerificarUsuarioSistema;

final class ResolverRutaInicial
{
    public function __construct(
        private readonly VerificarUsuarioSistema $verificarUsuarioSistema
    ) {
    }

    /** @param array<string, mixed> $usuario */
    public function ejecutar(array $usuario): string
    {
        $usuarioId = (int) ($usuario['id'] ?? 0);
        $ruta = '/inicio';

        if ($usuarioId > 0 && $this->verificarUsuarioSistema->ejecutar($usuarioId)) {
            $ruta = '/configuracion/funcionalidades';
        }

        return $ruta;
    }
}
