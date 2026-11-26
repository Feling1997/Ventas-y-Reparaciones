<?php

declare(strict_types=1);

namespace Ventas\Configuracion\Application;

use RuntimeException;
use Ventas\Core\Usuarios\Application\VerificarUsuarioSistema;

final class ConsultarConfiguracionInstalacion
{
    public function __construct(
        private readonly EstadoFuncionalidades $estadoFuncionalidades,
        private readonly VerificarUsuarioSistema $verificarUsuarioSistema
    ) {
    }

    /** @return array<string, mixed> */
    public function ejecutar(int $actorId): array
    {
        if (! $this->verificarUsuarioSistema->ejecutar($actorId)) {
            throw new RuntimeException('Sólo el usuario Sistema puede modificar esta configuración.');
        }

        $resultado = [
            'funcionalidades' => $this->estadoFuncionalidades->catalogo(),
        ];

        return $resultado;
    }
}
