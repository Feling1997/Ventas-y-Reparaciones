<?php

declare(strict_types=1);

namespace Ventas\Configuracion\Application;

use RuntimeException;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Core\Usuarios\Application\VerificarUsuarioSistema;
use Ventas\Core\Usuarios\Domain\Repositorios\UsuarioRepository;

final class ConsultarConfiguracionAcceso
{
    public function __construct(
        private readonly ConfiguracionRepository $configuracionRepository,
        private readonly UsuarioRepository $usuarioRepository,
        private readonly VerificarUsuarioSistema $verificarUsuarioSistema
    ) {
    }

    /** @return array<string, mixed> */
    public function ejecutar(int $actorId): array
    {
        if (! $this->verificarUsuarioSistema->ejecutar($actorId)) {
            throw new RuntimeException('Sólo el usuario Sistema puede modificar el acceso de la instalación.');
        }

        $usuarios = [];

        foreach ($this->usuarioRepository->listar() as $usuario) {
            $datos = $usuario->comoArray();

            if ((bool) ($datos['activo'] ?? false) && ! (bool) ($datos['es_tecnico'] ?? false)) {
                $usuarios[] = $datos;
            }
        }

        $resultado = [
            'acceso' => $this->configuracionRepository->obtenerAuth(),
            'usuarios' => $usuarios,
        ];

        return $resultado;
    }
}
