<?php

declare(strict_types=1);

namespace Ventas\Auth\Application;

use RuntimeException;
use Ventas\Auth\Domain\Repositorios\SesionAuthRepository;
use Ventas\Core\Usuarios\Domain\Repositorios\UsuarioRepository;

final class IniciarAccesoAdministrativo
{
    public function __construct(
        private readonly UsuarioRepository $usuarioRepository,
        private readonly SesionAuthRepository $sesionAuthRepository
    ) {
    }

    /** @return array<string, mixed> */
    public function ejecutar(string $usuario, string $clave, bool $desdeAccesoLocal): array
    {
        $sistema = $this->usuarioRepository->autenticarSistema($usuario, $clave);

        if ($sistema === null) {
            throw new RuntimeException('Las credenciales administrativas no son válidas.');
        }

        $datos = $sistema->comoArray();
        $sesion = [
            'id' => (int) ($datos['id'] ?? 0),
            'usuario' => (string) ($datos['usuario'] ?? ''),
            'rol' => (string) ($datos['roles'][0]['nombre'] ?? 'Tecnico del sistema'),
            'permisos' => [],
            'acceso_administrativo' => true,
            'retornar_acceso_local' => $desdeAccesoLocal,
        ];
        $this->sesionAuthRepository->guardarUsuario($sesion);

        return $sesion;
    }
}
