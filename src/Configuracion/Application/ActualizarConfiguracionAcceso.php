<?php

declare(strict_types=1);

namespace Ventas\Configuracion\Application;

use RuntimeException;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Core\Usuarios\Application\VerificarUsuarioSistema;
use Ventas\Core\Usuarios\Domain\Repositorios\UsuarioRepository;

final class ActualizarConfiguracionAcceso
{
    public function __construct(
        private readonly ConfiguracionRepository $configuracionRepository,
        private readonly UsuarioRepository $usuarioRepository,
        private readonly VerificarUsuarioSistema $verificarUsuarioSistema
    ) {
    }

    public function ejecutar(string $modo, int $usuarioLocalId, int $actorId): bool
    {
        if (! $this->verificarUsuarioSistema->ejecutar($actorId)) {
            throw new RuntimeException('Sólo el usuario Sistema puede modificar el acceso de la instalación.');
        }

        if (! in_array($modo, ['login', 'local_directo'], true)) {
            throw new RuntimeException('El modo de acceso seleccionado no es válido.');
        }

        if ($modo === 'local_directo') {
            $this->validarUsuarioLocal($usuarioLocalId);
        }

        $guardado = $this->configuracionRepository->guardar([
            'auth_modo' => $modo,
            'acceso_local_usuario_id' => $modo === 'local_directo' ? (string) $usuarioLocalId : '0',
        ]);

        if (! $guardado) {
            throw new RuntimeException('No se pudo guardar el acceso de la instalación.');
        }

        return $guardado;
    }

    private function validarUsuarioLocal(int $usuarioId): void
    {
        $usuario = $usuarioId > 0 ? $this->usuarioRepository->buscarPorId($usuarioId) : null;
        $datos = $usuario?->comoArray() ?? [];
        $valido = $usuario !== null
            && $usuario->activo()
            && ! (bool) ($datos['es_tecnico'] ?? false);

        if (! $valido) {
            throw new RuntimeException('Seleccione un usuario local real, activo y distinto de Sistema.');
        }
    }
}
